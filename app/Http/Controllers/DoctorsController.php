<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Doctor;
use App\Models\Product;
use App\Services\DoctorCouponService;
use App\Services\DoctorSettlementService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class DoctorsController extends Controller
{
    public function list(Request $request, DoctorCouponService $service)
    {
        $request->validate(['search' => 'nullable|string|max:150']);
        $search = trim((string) $request->query('search', ''));
        $query = Doctor::with(['products:id,name,ean,minsan,brand_id', 'brands:id,name', 'managedCoupon']);
        foreach (preg_split('/\s+/u', $search, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $term) {
            $pattern = '%' . mb_strtolower($term) . '%';
            $query->where(function ($q) use ($pattern) {
                $q->whereRaw('LOWER(name) LIKE ?', [$pattern])
                    ->orWhereRaw('LOWER(surname) LIKE ?', [$pattern])
                    ->orWhereRaw('LOWER(token) LIKE ?', [$pattern]);
            });
        }
        $doctors = $query->orderByRaw('LOWER(surname)')->orderByRaw('LOWER(name)')
            ->orderBy('id')->get()->map(fn ($doctor) => $service->configuration($doctor));
        if ($request->filled('edit')) {
            return redirect()->route('doctorsedit', ['id' => $request->input('edit')]);
        }
        return view('doctors.list', ['doctors' => $doctors, 'search' => $search, 'checkoutReady' => config('doctor-coupons.checkout_ready')]);
    }

    public function create(Request $request)
    {
        return $this->editor($request, null, 'doctors.create');
    }

    public function edit(Request $request, DoctorCouponService $service, $id)
    {
        return $this->editor($request, $service->configuration(Doctor::findOrFail($id)), 'doctors.edit');
    }

    private function editor(Request $request, ?array $edit, string $view)
    {
        $id = $edit['id'] ?? null;
        $input = $request->session()->getOldInput();
        if ($request->session()->hasOldInput() && ($input['association_form_complete'] ?? null) === '1' && (string) ($input['id'] ?? '') === (string) $id) {
            $edit = array_merge($edit ?? [], array_intersect_key($input, array_flip([
                'name','surname','percentage','commission_all_products','coupon_percentage','coupon_active','token','adopt_existing_coupon','coupon_start_date','coupon_end_date','coupon_minimum_purchase','coupon_max_use',
            ])), [
                'id' => $id,
                'products' => Product::whereIn('id', array_filter((array) ($input['product_ids'] ?? []), fn ($id) => is_scalar($id) && ctype_digit((string) $id)))->get(['id','name','ean','minsan','brand_id'])->map(fn ($product) => array_merge($product->toArray(), ['commission_rate' => $this->oldRate($input, 'product', $product->id)])),
                'brands' => Brand::whereIn('id', array_filter((array) ($input['brand_ids'] ?? []), fn ($id) => is_scalar($id) && ctype_digit((string) $id)))->get(['id','name'])->map(fn ($brand) => array_merge($brand->toArray(), ['commission_rate' => $this->oldRate($input, 'brand', $brand->id)])),
            ]);
        }
        return view($view, [
            'brands' => Brand::orderBy('name')->get(['id','name']),
            'editDoctor' => $edit,
            'checkoutReady' => config('doctor-coupons.checkout_ready'),
        ]);
    }

    private function oldRate(array $input, string $scope, int $id): ?string
    {
        $value = ((array) ($input[$scope.'_commissions'] ?? []))[$id] ?? null;
        return is_scalar($value) ? (string) $value : null;
    }

    public function searchProducts(Request $request)
    {
        $data = $request->validate(['search' => 'required|string|min:2|max:100']);
        $search = trim($data['search']);
        return response()->json(Product::query()->where(function ($q) use ($search) {
            $q->where('name', 'like', "%{$search}%")->orWhere('ean', 'like', "%{$search}%")
                ->orWhere('minsan', 'like', "%{$search}%");
        })->orderBy('name')->limit(25)->get(['id','name','ean','minsan','brand_id']));
    }

    public function view(Request $request, $id, DoctorSettlementService $settlements)
    {
        $doctor = Doctor::where('token', $id)->firstOrFail();
        if ($request->boolean('retroactive')) return app(DoctorRetroactiveController::class)->screen($request, $doctor);
        $validator = Validator::make($request->query(), [
            'type' => ['sometimes', Rule::in(['day', 'week', 'month', 'year', 'tot', 'custom'])],
            'from' => ['exclude_unless:type,custom', 'required', 'date_format:Y-m-d'],
            'to' => ['exclude_unless:type,custom', 'required', 'date_format:Y-m-d', 'after_or_equal:from'],
            'print' => ['sometimes', 'boolean'],
            'payment' => ['sometimes', Rule::in(['all', 'unpaid', 'paid'])],
            'page' => ['sometimes', 'integer', 'min:1'],
            'page_table1' => ['sometimes', 'integer', 'min:1'],
        ], [
            'from.required' => 'Indicare la data iniziale.',
            'to.required' => 'Indicare la data finale.',
            'from.date_format' => 'La data iniziale non è valida.',
            'to.date_format' => 'La data finale non è valida.',
            'to.after_or_equal' => 'La data finale non può precedere la data iniziale.',
        ]);
        if ($validator->fails()) {
            return redirect()->route('doctorsview', ['id' => $doctor->token])
                ->withErrors($validator)->withInput($request->only(['from', 'to']));
        }

        $data = $validator->validated();
        $type = $data['type'] ?? 'tot';
        $now = now();
        [$start, $end] = match ($type) {
            'day' => [$now->copy()->startOfDay(), $now->copy()->startOfDay()],
            'week' => [$now->copy()->startOfWeek(), $now->copy()->endOfWeek()->startOfDay()],
            'month' => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()->startOfDay()],
            'year' => [$now->copy()->startOfYear(), $now->copy()->endOfYear()->startOfDay()],
            'custom' => [Carbon::parse($data['from'])->startOfDay(), Carbon::parse($data['to'])->startOfDay()],
            default => [null, null],
        };
        $from = $start?->toDateString();
        $to = $end?->toDateString();
        $until = $end?->copy()->addDay()->toDateString(); // limite esclusivo: include tutto l'ultimo giorno
        $periodLabel = !$start ? 'Tutto lo storico' : ($from === $to
            ? $start->format('d/m/Y') : $start->format('d/m/Y').' – '.$end->format('d/m/Y'));
        $payment = $data['payment'] ?? 'all';
        $filters = ['type' => $type, 'payment' => $payment];
        if ($type === 'custom') $filters += ['from' => $from, 'to' => $to];
        // Usa esattamente lo stesso intervallo per KPI, lista, catalogo e stampa.
        $queryType = $start ? 'custom' : 'tot';
        $allOrders = $settlements->decorate($doctor, $doctor->prescriberOrdersNoPage($queryType, $from, $until));
        $dueOrders = $allOrders->where('settlementStatus', 'unpaid')->values();
        $paidOrders = $allOrders->where('settlementStatus', 'paid')->values();
        $periodMatured = $allOrders->sum('commissionCents') / 100;
        $periodPaid = $allOrders->sum('paidCents') / 100;
        $dueCents = (int) $dueOrders->sum('dueCents');
        $dueCount = $dueOrders->count();
        $periodDue = $dueCents / 100;
        $bulkFingerprint = $settlements->fingerprint($dueOrders);
        $mismatch = $allOrders->contains(fn ($order) => $order->settlement && ($order->paidCents > $order->commissionCents || (!$order->recalculated && $order->commissionCents !== $order->paidCents)));
        $periodOrders = $payment === 'all' ? $allOrders->values() : $allOrders->where('settlementStatus', $payment)->values();
        $filteredPaid = $periodOrders->sum('paidCents') / 100;
        $filteredDue = $periodOrders->sum('dueCents') / 100;
        $paymentLabel = ['all' => 'Tutte', 'unpaid' => 'Da pagare', 'paid' => 'Pagate'][$payment];
        $sales = $periodOrders->flatMap(fn ($order) => $order->validProducts);
        $totalPrescriber = $sales->sum('quantity');
        $orderCount = $periodOrders->count();
        $totalCommission = $sales->sum('total_gain');
        $totalNet = $sales->sum(fn ($line) => round($line['net_amount'], 2));

        if ($request->boolean('print')) {
            return response()->view('doctors.print', compact(
                'doctor', 'periodLabel', 'periodOrders', 'totalPrescriber', 'orderCount', 'totalCommission', 'totalNet', 'paymentLabel', 'filteredPaid', 'filteredDue'
            ))->header('Cache-Control', 'private, no-store');
        }

        $catalogStats = $sales->groupBy('product_id')->map(fn ($rows) => [
            'quantity' => $rows->sum('quantity'),
            'gain' => $rows->sum('total_gain'),
        ]);
        $products = $doctor->eligibleProductsQuery()->orderBy('products.name')
            ->paginate(12, ['products.*'], 'page_table1')->appends($filters + $request->only('page'));
        $page = min(max(1, (int) ($data['page'] ?? 1)), max(1, (int) ceil($orderCount / 10)));
        $orders = new LengthAwarePaginator($periodOrders->forPage($page, 10)->values(), $orderCount, 10, $page, [
            'path' => $request->url(), 'pageName' => 'page',
            'query' => $filters + $request->only('page_table1'),
        ]);
        return view('doctors.view', compact(
            'doctor', 'type', 'products', 'totalPrescriber', 'orders', 'orderCount',
            'totalCommission', 'periodLabel', 'from', 'to', 'filters', 'catalogStats',
            'payment', 'paymentLabel', 'periodMatured', 'periodPaid', 'periodDue',
            'dueCents', 'dueCount', 'bulkFingerprint', 'mismatch'
        ));
    }

    public function save(Request $request, DoctorCouponService $service)
    {
        $request->validate(['id' => 'nullable|integer|exists:doctors,id',
            'association_form_complete' => 'required|accepted'], [
            'association_form_complete.accepted' => 'La selezione non è stata inviata integralmente. Verificare il caricamento della pagina o il limite max_input_vars del server.',
            'association_form_complete.required' => 'La selezione non è stata inviata integralmente. Verificare il caricamento della pagina o il limite max_input_vars del server.',
        ]);
        $doctor = $request->filled('id') ? Doctor::findOrFail($request->input('id')) : null;
        $data = $request->validate($service->rules($doctor === null));
        $doctor = $service->save($doctor, $data);
        return redirect('/doctors/list')->with('success', 'Medico e coupon ' . $doctor->token . ' salvati correttamente.');
    }
}
