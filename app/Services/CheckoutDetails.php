<?php
namespace App\Services;

class CheckoutDetails
{
    public static function addressReady($address, bool $shipping = false): bool
    {
        return $address && filled($address->address) && preg_match('/^\d{5}$/D', $address->cap)
            && $address->city && filled($address->phone)
            && (!$shipping || filled($address->recipient_name));
    }

    public static function ready($user): bool
    {
        // Existing company flow is unchanged apart from checking addresses.
        return filled($user->name) && filled($user->surname)
            && ($user->user_type != 0 || filled($user->cf))
            && self::addressReady($user->billingAddresses()->first())
            && $user->shippingAddresses()->get()->contains(fn($a) => self::addressReady($a, true));
    }
}
