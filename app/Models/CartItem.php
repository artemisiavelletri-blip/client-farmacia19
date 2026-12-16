<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CartItem extends Model
{
    protected $fillable = ['user_id', 'product_id', 'quantity'];

    public function product() {
        return $this->belongsTo(Product::class);
    }

    public function getSubtotalNoDiscountAttribute()
    {
        if (!$this->product) {
            return 0;
        }

        return $this->product->final_price * $this->quantity;
    }

    public function getSubtotalAttribute()
    {
        return $this->subtotalnodiscount - $this->discount;
    }

    public function getDiscountAttribute()
    {
        if (!$this->product) return 0;
        $coupon = $this->discounts->first();
        if (!$coupon || !$coupon->isValid() || !$coupon->appliesToProduct($this->product)) return 0;
        if ($coupon->minimum_purchase !== null &&
            static::where('user_id', $this->user_id)->with('product')->get()->sum->subtotalnodiscount < $coupon->minimum_purchase) return 0;
        return $this->subtotalnodiscount * (float) $coupon->percentage / 100;
    }

    public function getSubtotalNoIvaAttribute()
    {
        if (!$this->product || !$this->product->iva) {
        return 0;
        }

        $priceWithVat = $this->product->final_price;
        $vatPercentage = $this->product->iva->percentage;

        // Scorporo IVA
        $priceWithoutVat = $priceWithVat / (1 + ($vatPercentage / 100));

        return $priceWithoutVat * $this->quantity;
    }

    public function getTotalVatAttribute()
    {
        if (!$this->product || !$this->product->iva) {
        return 0;
        }

        $priceWithVat = $this->product->final_price;

        $vatPercentage = $this->product->iva->percentage;

        // Scorporo IVA
        $priceWithoutVat = $priceWithVat / (1 + ($vatPercentage / 100));
        $vatAmount = $priceWithVat - $priceWithoutVat;

        return $vatAmount * $this->quantity;
    }

    // CartItem.php
    public function discounts()
    {
        return $this->belongsToMany(
            Promotion::class,
            'cart_item_discount',
            'cart_item_id',
            'discount_id'
        );
    }
}

