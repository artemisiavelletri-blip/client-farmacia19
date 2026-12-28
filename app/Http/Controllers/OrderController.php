<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Telegram\Bot\Laravel\Facades\Telegram;
use Illuminate\Support\Facades\Validator;
use App\Services\Track123Service;
use Illuminate\Support\Facades\Mail;
use Stripe\Stripe;
use Stripe\PaymentIntent;
use Carbon\Carbon;
use Cmixin\BusinessDay;

use App\Models\Order;
use App\Models\OrderReturn;
use App\Models\ReasonReturn;
use App\Mail\RefundMail;
use App\Mail\OrderCancelledMail;

use App\Services\Google\GmailService;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $validator = Validator::make($request->only(['q', 'status', 'from', 'to']), [
            'q' => ['nullable', 'string', 'max:80'],
            'status' => ['nullable', 'in:all,active,delivered,cancelled'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => array_merge(['nullable', 'date_format:Y-m-d'], $request->filled('from') ? ['after_or_equal:from'] : []),
        ], [
            'q.max' => 'Il numero ordine deve contenere al massimo 80 caratteri.',
            'status.in' => 'Seleziona uno stato valido.',
            'from.date_format' => 'Inserisci una data iniziale valida.',
            'to.date_format' => 'Inserisci una data finale valida.',
            'to.after_or_equal' => 'La data finale non può precedere la data iniziale.',
        ]);

        if ($validator->fails()) {
            return redirect(url('/order-list'))->withErrors($validator);
        }

        $validated = $validator->validated();
        $filters = [
            'q' => ltrim(trim($validated['q'] ?? ''), '# '),
            'status' => $validated['status'] ?? 'all',
            'from' => $validated['from'] ?? '',
            'to' => $validated['to'] ?? '',
        ];

        // Filtrare e paginare sempre gli ordini del cliente autenticato.
        $query = Order::query()
            ->where('user_id', $request->user()->id)
            ->with(['items' => function ($items) {
                $items->select('id', 'order_id', 'product_id', 'product_name', 'quantity')
                    ->orderBy('id')
                    ->with('product:id,name,image');
            }]);

        if ($filters['q'] !== '') {
            $query->where('order_number', 'like', '%' . addcslashes($filters['q'], '\\%_') . '%');
        }

        if ($filters['status'] === 'active') {
            $query->whereIn('status', ['pending', 'processing', 'shipped']);
        } elseif (in_array($filters['status'], ['delivered', 'cancelled'], true)) {
            $query->where('status', $filters['status']);
        }

        if ($filters['from'] !== '') {
            $query->where('created_at', '>=', $filters['from'] . ' 00:00:00');
        }

        if ($filters['to'] !== '') {
            $query->where('created_at', '<', Carbon::parse($filters['to'])->addDay()->startOfDay());
        }

        $orders = $query->orderByDesc('created_at')->orderByDesc('id')->paginate(10)
            ->appends(array_filter($filters, fn ($value) => $value !== ''));

        return view('auth.order-list', [
            'orders' => $orders,
            'filters' => $filters,
        ]);
    }

    public function orderDetail(Request $request,$id)
    {
        $order = Order::with('city')->where('user_id',$request->user()->id)->where('order_number',$id)->firstOrFail();

        $courierCode = 'poste-italiane';
        $trackingNumber = $order->tracking_number;

        // Chiama la funzione dal servizio
        $service = new Track123Service();

        $trackingData = $service->track($order->tracking_number, 'poste-italiane');

        $cancelled = false;
        if ($order->created_at >= now()->subHours(24) && !$order->tracking_number && $order->status != 'cancelled') {
            $cancelled = true;
        }       

        // Abilitiamo la gestione dei giorni lavorativi per l'Italia
        BusinessDay::enable(Carbon::class, 'it-national');

        // Data dell'ordine
        $ordine = Carbon::parse($order->created_at);

        // Calcolo il limite minimo (3 giorni lavorativi dopo l'ordine)
        $inizioFinestra = $ordine->copy()->addBusinessDays(3);

        // Calcolo il limite massimo (15 giorni naturali dall'inizio della finestra)
        $fineFinestra = $inizioFinestra->copy()->addDays(15);

        $refund = false;
        $oggi = Carbon::now();
        // Controllo se la data calcolata rientra nella finestra
        if ($oggi->between($inizioFinestra, $fineFinestra) && $order->status != 'cancelled' && $order->returns->isEmpty()) {
            $refund = true;
        }

        return view('auth.order-detail', [
            'order' => $order,
            'trackingData' => $trackingData['tracking'],
            'status' => $trackingData['status'],
            'cancelled' => $cancelled,
            'refund' => $refund
        ]);
    }

    public function orderDelete(Request $request, $id)
    {
        $order = Order::where('order_number',$id)->where('user_id',auth()->user()->id)->firstOrFail();
        if(\App\Services\F19OrderBalance::blockLegacy($order)) return back()->with('error','Usa la sezione saldo o contatta l’assistenza per annullare questo ordine.');
        $method = $order->payment_method;
        if ($order->created_at >= now()->subHours(24) && !$order->tracking_number && $order->status != 'cancelled') {

            try{
                $order=\Illuminate\Support\Facades\DB::transaction(function()use($order){
                    $current=Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
                    if(\App\Services\F19OrderBalance::blockLegacy($current) || $current->status==='cancelled' || $current->tracking_number)
                        throw new \RuntimeException('Ordine non più annullabile automaticamente.');
                    foreach($current->items as $item){
                        $product=$item->product()->lockForUpdate()->first();
                        if($product){$product->stock+=$item->quantity;$product->save();}
                    }
                    $current->status='cancelled';$current->save();return $current;
                },3);

                switch ($method) {
                    case 'stripe':
                        $payment_method_telegram = 'Carta';
                        break;
                    case 'paypal':
                        $payment_method_telegram = 'PayPal';
                        break;
                    case 'bank_transfer':
                        $payment_method_telegram = 'Bonifico';
                        break;
                    case 'cod':
                        $payment_method_telegram = 'Contrassegno';
                        break;
                }

                $chatId = '-5268274429';
                $text = "❌ <b>Ordine Annullato.</b>\n<b>Ordine Numero:</b> " . $order->order_number .  "\n<b>Medoto Pagamento:</b> " . $payment_method_telegram;

                $response = Telegram::sendMessage([
                    'chat_id' => $chatId,
                    'text' => $text,
                    'parse_mode' => 'HTML'
                ]);

                $gmail = app(GmailService::class);

                $gmail->sendEmail(
                    auth()->user()->email,
                    'Ordine #' . $order->order_number . ' - Cancellato',
                    'emails.orderCancelled', // 👈 blade
                    [
                        'order' => $order
                    ]
                );

                return redirect()
                    ->back()
                    ->with('success', 'Ordine annullato con successo.');
            } catch (\Exception $e) {
                return back()->with('error', $e->getMessage());
            }
        }

        return redirect()
            ->back()
            ->with('error', "Non è possibile annullare l'ordine in quanto sono passate 24 ore.");
    }

    public function refundRequest(Request $request,$id)
    {
        $order = Order::where('order_number',$id)->where('user_id',auth()->user()->id)->firstOrFail();

        $reason_return = ReasonReturn::get();

        return view('auth.refund-request', [
            'order' => $order,
            'reason_return' => $reason_return
        ]);
    }

    public function refundRequestPost(Request $request,$id)
    {
        // Validazione
        $validator = Validator::make($request->all(), [
            'option' => ['required','in:1,2,3,4,5,6,7,8,9,10'],
            'images' => [
                'required_if:option,1,2,8,10',
                'array',
                'min:2',
                'max:3'
            ],

            'images.*' => [
                'image',
                'mimes:jpg,jpeg,png',
                'max:2048'
            ],
            'message' => 'required',
            'products' => 'required|array|min:1'
        ], [
            'option.required' => 'Il campo motivo è obbligatorio',
            'message.required' => 'Il campo commento è obbligatorio',
            'images.required_if' => 'Le immagini sono obbligatorie',
            'images.max' => 'Devi caricare massimo 3 immagini',
            'images.min' => 'Devi caricare minimo 2 immagini',
            'products.required' => 'Selezionare almeno un prodotto per cui richiedere il reso',
            'products.min' => 'Selezionare almeno un prodotto per cui richiedere il reso',
            'products.array' => 'Selezionare almeno un prodotto per cui richiedere il reso'
        ]);

        if ($validator->fails()) {
            return redirect()
                ->back()
                ->withErrors($validator)
                ->withInput();
        }

        $order = Order::where('order_number',$id)->firstOrFail();

        $token = strtoupper(Str::random(10));

        $return = new OrderReturn();
        $return->order_id = $order->id;
        $return->reason_id = $request->option;
        $return->message = $request->message;

        do {
            $token = strtoupper(Str::random(10));
        } while (OrderReturn::where('token', $token)->exists());
        $return->token = $token;

        $paths = [];

        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                $paths[] = $image->store('returns', 'local'); 
            }
        }

        $return->image1 = $paths[0] ?? null;
        $return->image2 = $paths[1] ?? null;
        $return->image3 = $paths[2] ?? null;

        $return->status = 0;

        $return->save();

        foreach ($request->products as $productId) {
            $return->items()->create([
                'product_id' => $productId,
            ]);
        }

        switch ($order->payment_method) {
            case 'stripe':
                $payment_method_telegram = 'Carta';
                break;
            case 'paypal':
                $payment_method_telegram = 'PayPal';
                break;
            case 'bank_transfer':
                $payment_method_telegram = 'Bonifico';
                break;
            case 'cash_on_delivery':
                $payment_method_telegram = 'Contrassegno';
                break;
        }

        $gmail = app(GmailService::class);

        $gmail->sendEmail(
            auth()->user()->email,
            'Richiesta di rimborso – Ordine #' . $order->order_number,
            'emails.refund', // 👈 blade
            [
                'order_number' => $order->order_number
            ]
        );

        $chatId = '-5268274429';
        $text = "⚠️ <b>Richiesta Reso.</b>\n<b>Reso Numero:</b> " . $return->token .  "\n<b>Medoto Pagamento:</b> " . $payment_method_telegram;

        $response = Telegram::sendMessage([
            'chat_id' => $chatId,
            'text' => $text,
            'parse_mode' => 'HTML'
        ]);

        return redirect()
            ->route('orderDetail', $id)
            ->with('success', 'Richiesta di reso inviata con successo.');

    }

    public function refundRequestTracking(Request $request, $token)
    {
        $validated = $request->validate([
            'tracking' => ['required', 'string', 'max:150'],
        ]);

        $order = Order::where('user_id', auth()->id())
            ->whereHas('returns', function ($query) use ($token) {
                $query->where('token', $token);
            })
            ->firstOrFail();

        $refund = $order->returns()
            ->where('token', $token)
            ->firstOrFail();

        // Tracking consentito solo dopo l'accettazione.
        if ((int) $refund->status !== 1) {
            return back()->with(
                'error',
                'Il reso deve essere accettato prima di inserire il tracking.'
            );
        }

        // Non modificare il tracking dopo il rimborso.
        if ($refund->refund_type !== null) {
            return back()->with(
                'error',
                'Il rimborso è già stato emesso.'
            );
        }

        $oldTracking = $refund->tracking_refund;

        $refund->tracking_refund = $validated['tracking'];
        $refund->save();

        if ($validated['tracking'] !== $oldTracking) {
            $service = new Track123Service();

            $service->track($validated['tracking']);
        }

        return redirect()
            ->route('orderDetail', $order->order_number)
            ->with('success', 'Tracking aggiornato con successo.');
    }
}
