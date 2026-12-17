<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\CheckoutDetails;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Farmacia19CheckoutDetailsController extends Controller
{
    private function address($address): ?array
    {
        if (!$address) return null;
        return [
            'id' => $address->id,
            'address' => $address->address,
            'city_id' => $address->city_id,
            'city_name' => $address->city?->name,
            'cap' => $address->cap,
            'phone' => $address->phone,
            'note' => $address->note,
            'recipient_name' => $address->recipient_name,
        ];
    }

    private function shipping(User $user)
    {
        $addresses = $user->shippingAddresses()->orderByDesc('default')->orderBy('id')->get();
        return $addresses->first(fn ($a) => CheckoutDetails::addressReady($a, true))
            ?? $addresses->first();
    }

    public function show(Request $request)
    {
        $user = $request->user();
        $shipping = $this->shipping($user);
        return response()->json([
            'ready' => CheckoutDetails::ready($user),
            'cart_empty' => !$user->cartItems()->exists(),
            'shipping_ready' => CheckoutDetails::addressReady($shipping, true),
            'user' => [
                'user_type' => $user->user_type, 'name' => $user->name,
                'surname' => $user->surname, 'cf' => $user->cf,
                'company_society' => $user->company_society,
                'company_cf' => $user->company_cf, 'company_pi' => $user->company_pi,
                'company_sdi' => $user->company_sdi, 'company_pec' => $user->company_pec,
            ],
            'billing' => $this->address($user->billingAddresses()->first()),
            'shipping' => $this->address($shipping),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $rules = [
            'name' => 'required|string|max:255', 'surname' => 'required|string|max:255',
            'address' => 'required|string|max:255', 'cap' => 'required|digits:5',
            'city_id' => 'required|integer|exists:cities,id', 'phone' => 'required|string|max:20',
            'note' => 'nullable|string|max:255', 'shipping_mode' => 'required|in:same,separate,keep',
        ];
        if ((int) $user->user_type === 0) {
            $rules['cf'] = ['required', 'string', 'size:16', 'regex:/^[A-Z]{6}[0-9]{2}[A-Z][0-9]{2}[A-Z][0-9]{3}[A-Z]$/i'];
        } else {
            $rules += [
                'company_society' => 'required|string|max:255', 'company_cf' => 'required|string|max:255',
                'company_pi' => 'required|string|max:11', 'company_sdi' => 'nullable|string|max:255',
                'company_pec' => 'nullable|email|max:255',
            ];
        }
        if ($request->input('shipping_mode') === 'separate') {
            foreach (['address','cap','city_id','phone','note'] as $field) $rules['shipping_'.$field] = $rules[$field];
            $rules['recipient_name'] = 'required|string|max:255';
        }
        $data = $request->validate($rules);
        $lock = Cache::lock('farmacia19:checkout:user:'.$user->id, 120);
        if (!$lock->get()) return response()->json(['message' => 'Checkout in elaborazione. Riprova.'], 409);
        try {
            DB::transaction(function () use ($user, $data) {
                $user = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
                if (!$user->cartItems()->exists()) {
                    throw ValidationException::withMessages(['cart' => ['Il carrello è vuoto.']]);
                }
                $profile = ['name'=>$data['name'], 'surname'=>$data['surname'], 'phone'=>$data['phone']];
                if ((int) $user->user_type === 0) {
                    $profile['cf'] = strtoupper($data['cf']);
                } else {
                    foreach (['company_society','company_cf','company_pi','company_sdi','company_pec'] as $field) {
                        $profile[$field] = $data[$field] ?? null;
                    }
                }
                $shipping = $this->shipping($user);
                $shippingReady = CheckoutDetails::addressReady($shipping, true);
                if ($data['shipping_mode'] === 'keep' && !$shippingReady) {
                    throw ValidationException::withMessages(['shipping_mode' => ['Completa l’indirizzo di spedizione.']]);
                }
                $user->fill($profile)->save();
                $fields = ['address','cap','city_id','phone','note'];
                $values = array_intersect_key($data, array_flip($fields));
                $values['note'] = $data['note'] ?? null;
                $user->billingAddresses()->firstOrNew(['type'=>'billing'])->fill($values)->save();
                if ($data['shipping_mode'] !== 'keep') {
                    if ($data['shipping_mode'] === 'separate') {
                        foreach ($fields as $field) $values[$field] = $data['shipping_'.$field] ?? null;
                    }
                    $values['recipient_name'] = $data['shipping_mode'] === 'same'
                        ? trim($user->name.' '.$user->surname) : $data['recipient_name'];
                    // Preserve existing complete addresses, re-use only an incomplete record.
                    if (!$shipping || $shippingReady) {
                        $shipping = $user->shippingAddresses()->make(['type' => 'shipping']);
                    }
                    $shipping->fill($values);
                    $user->shippingAddresses()->update(['default'=>null]);
                    $shipping->default = 1;
                    $shipping->save();
                }
                if (!CheckoutDetails::ready($user)) {
                    throw ValidationException::withMessages(['checkout_details' => ['Completa i dati richiesti.']]);
                }
            });
            $request->user()->refresh();
            return $this->show($request);
        } finally {
            $lock->release();
        }
    }
}
