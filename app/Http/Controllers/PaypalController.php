<?php
namespace App\Http\Controllers;

use Srmklive\PayPal\Services\PayPal as PayPalClient;
use Illuminate\Http\Request;

class PayPalController extends Controller
{
   public function createPayment()
   {
       $provider = new PayPalClient;
       $provider->setApiCredentials(config('paypal'));
       $paypalToken = $provider->getAccessToken();

       $response = $provider->createOrder([
           "intent" => "CAPTURE",
           "purchase_units" => [
               [
                   "amount" => [
                       "currency_code" => "USD",
                       "value" => "100.00"
                   ]
               ]
           ],
           "application_context" => [
               "cancel_url" => route('paypal.cancel'),
               "return_url" => route('paypal.success'),
           ]
       ]);

       if (isset($response['id']) && $response['id'] != null) {
           foreach ($response['links'] as $link) {
               if ($link['rel'] === 'approve') {
                   return redirect()->away($link['href']);
               }
           }
       }


       return redirect()->route('paypal.cancel');
   }

   public function success(Request $request)
   {
       $provider = new PayPalClient;
       $provider->setApiCredentials(config('paypal'));
       $paypalToken = $provider->getAccessToken();
       $response = $provider->capturePaymentOrder($request['token']);


       if (isset($response['status']) && $response['status'] == 'COMPLETED') {
           return "Payment successful!";
       }


       return redirect()->route('paypal.cancel');
   }

   public function cancel()
   {
       return "Payment cancelled!";
   }
}