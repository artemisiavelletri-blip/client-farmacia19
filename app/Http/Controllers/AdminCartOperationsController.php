<?php

namespace App\Http\Controllers;

use App\Services\AdminCartOperations;
use App\Services\AdminCartCoupons;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AdminCartOperationsController extends Controller
{
    public function index(Request $request, AdminCartOperations $service)
    {
        abort_unless($service->allowed($request), 403);
        // Only POST filters: customer names do not enter URL/access-log query strings.
        $input = $request->isMethod('post') ? $request->only(['search','per_page','page']) : [];
        $validator = Validator::make($input, [
            'search' => ['nullable','string','max:120'],
            'per_page' => ['nullable','integer','in:15,30,50'],
            'page' => ['nullable','integer','min:1','max:100000'],
        ]);
        if ($validator->fails()) {
            return response('Parametri non validi.', 422, [
                'Cache-Control' => 'private, no-store, max-age=0',
                'Referrer-Policy' => 'no-referrer',
            ]);
        }
        $data = $validator->validated();
        $report = $service->report($request, trim($data['search'] ?? ''), (int) ($data['per_page'] ?? 15), (int) ($data['page'] ?? 1));
        return response()->view('products.cart-operations', $report)
            ->header('Cache-Control', 'private, no-store, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('X-Robots-Tag', 'noindex, nofollow, noarchive');
    }
    public function coupon(Request $request, AdminCartOperations $service, AdminCartCoupons $coupons)
    {
        abort_unless($service->allowed($request), 403);
        $data = $request->validate([
            'customer_id' => ['required','integer','min:1'],
            'coupon_id' => ['required','integer','min:1'],
            'snapshot' => ['required','regex:/^[a-f0-9]{64}$/'],
            'confirm' => ['accepted'],
        ]);
        try {
            $coupons->apply((int) $data['customer_id'], (int) $data['coupon_id'], $data['snapshot']);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return redirect()->route('f19.cart-operations')->with('f19_coupon_error', $e->errors()['coupon'][0] ?? 'Coupon non applicato.');
        }
        return redirect()->route('f19.cart-operations')->with('f19_coupon_success', 'Coupon aggiornato sul carrello.');
    }
}
