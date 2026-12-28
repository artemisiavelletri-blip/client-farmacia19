<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\User;

class CheckoutDetailsController extends Controller
{
    public function prepareNexi(Request $request)
    {
        $data = $request->validate(['codTrans'=>'required|string|max:64','shipping_address'=>'required|integer']);
        $user = $request->user();
        $lock=\Illuminate\Support\Facades\Cache::lock('farmacia19:checkout:user:'.$user->id,120);
        abort_unless($lock->get(),409,'Checkout occupato.');
        try {
        \App\Services\F19CreditCheckout::assertIdle((int)$user->id);
        $key = 'nexi_payment_'.$data['codTrans'];
        $payment = \Illuminate\Support\Facades\Cache::get($key);
        abort_unless($payment && (int) $payment['user_id'] === (int) $user->id
            && ($payment['tipo_richiesta'] ?? null) === 'PP'
            && (int) $payment['importo'] === (int) round($user->cart_total * 100)
            && !$user->cartItems()->get()->isEmpty()
            && \App\Services\CheckoutDetails::ready($user)
            && \App\Services\CheckoutDetails::addressReady($user->shippingAddresses()->find($data['shipping_address']), true), 422);
        $payment['shipping_id'] = (int) $data['shipping_address'];
        \Illuminate\Support\Facades\Cache::put($key, $payment, now()->addHours(2));
        \Illuminate\Support\Facades\Cache::put('f19-web-nexi-active-'.$user->id,$data['codTrans'],now()->addHours(2));
        return response()->json(['ok'=>true]);
        } finally { $lock->release(); }
    }

    public function store(Request $request)
    {
        $user = $request->user();
        if (!$user->cartItems()->exists()) {
            return redirect()->route('cart.shop_cart')->with('error', 'Il carrello è vuoto.');
        }
        abort_unless($user->user_type == 0, 403);
        $rules = [
            'name' => 'required|string|max:255', 'surname' => 'required|string|max:255',
            'cf' => ['required','string','size:16','regex:/^[A-Z]{6}[0-9]{2}[A-Z][0-9]{2}[A-Z][0-9]{3}[A-Z]$/i'],
            'address' => 'required|string|max:255', 'cap' => 'required|digits:5',
            'city_id' => 'required|integer|exists:cities,id', 'phone' => 'required|string|max:20',
            'note' => 'nullable|string|max:255', 'same' => 'required|in:0,1',
        ];
        if (!$request->boolean('same')) {
            foreach (['address','cap','city_id','phone','note'] as $field) $rules['shipping_'.$field] = $rules[$field];
            $rules['recipient_name'] = 'required|string|max:255';
        }
        $data = $request->validate($rules);
        DB::transaction(function () use ($user, $data, $request) {
            $user = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $user->fill(['name'=>$data['name'],'surname'=>$data['surname'],'cf'=>strtoupper($data['cf']),'phone'=>$data['phone']])->save();
            $billing = $user->billingAddresses()->firstOrNew(['type'=>'billing']);
            $values = array_intersect_key($data, array_flip(['address','cap','city_id','phone','note']));
            $values['note'] = $data['note'] ?? null;
            $billing->fill($values)->save();
            $shipping = $user->shippingAddresses()->orderByDesc('default')->firstOrNew(['type'=>'shipping']);
            if (!$request->boolean('same')) {
                foreach (['address','cap','city_id','phone','note'] as $field) $values[$field] = $data['shipping_'.$field] ?? null;
            }
            $shipping->fill($values + ['recipient_name'=>$request->boolean('same') ? $user->name.' '.$user->surname : $data['recipient_name']]);
            $user->shippingAddresses()->update(['default'=>null]);
            $shipping->default = 1;
            $shipping->save();
        });
        return redirect()->route('cart.shop_checkout');
    }
}
