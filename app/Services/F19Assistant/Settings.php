<?php
namespace App\Services\F19Assistant;

use Illuminate\Support\Facades\DB;

class Settings {
    public const TOPICS = [
        'shipping'=>'Spedizioni','payments'=>'Pagamenti','returns'=>'Resi',
        'coupons'=>'Coupon e offerte','contact'=>'Contatti','orders'=>'Ordini e tracking','privacy'=>'Privacy',
    ];
    public static function get(): ?object {
        return DB::table('f19_ai_settings')->where('id',1)->first();
    }
    public static function faq(object $settings): array {
        return array_intersect_key((array) json_decode($settings->faq,true), self::TOPICS);
    }
    public static function modelRate(string $model): array {
        $rate=config('f19-assistant.models')[$model]??null;
        if (!$rate) throw new \RuntimeException('Modello non consentito');
        return $rate;
    }
}
