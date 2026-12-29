<?php

namespace App\Services\F19Assistant;

/** Only explicit, simple catalogue lookups. No price or medical interpretation. */
final class NamedProductQuery
{
    public static function extract(string $message): ?string
    {
        $message = trim($message);
        if (!preg_match('/^(?:(?:ciao|salve|buongiorno|buonasera)[,!:]?\s+)?(?:avete|avresti|avreste|hai|cerco|cercavo|sto cercando|vorrei acquistare|vendete|tenete|mi serve|mi servirebbe|disponete di)\s+(.+?)\s*[?!.]*$/iu', $message, $match)) {
            return null;
        }
        $term = trim(preg_replace('/^(?:il|lo|la|i|gli|le|un|una)\s+/iu', '', $match[1]) ?? '');
        $term = trim(preg_replace('/\s+(?:in magazzino|disponibile|disponibili|grazie|per favore)\s*$/iu', '', $term) ?? '');
        if ($term === '' || mb_strlen($term) > 85
            || preg_match('/[^\p{L}\p{N}\s.\-+]/u', $term)
            || preg_match('/\b(?:sotto|sopra|entro|budget|euro|prezz[oi]|cost[oi]|economico|economica|offert[ae]|scont[oi]|oppure|alternativ[ae]|miglior[ei]|consigli[oa]|per|con|senza|uso|usare|funziona|serve|spedizion[ei]|pagament[oi]|coupon|scadenza)\b/iu', $term)) {
            return null;
        }
        $words = explode(' ', self::normalize($term));
        if (count($words)>8 || mb_strlen($words[0])<3 || !preg_match('/\p{L}/u', $words[0])) {
            return null;
        }
        return $term;
    }

    public static function normalize(string $text): string
    {
        return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', mb_strtolower($text, 'UTF-8')) ?? '');
    }

    public static function matches(string $name, string $term): bool
    {
        $term = self::normalize($term);
        return $term !== '' && str_contains(' '.self::normalize($name).' ', ' '.$term.' ');
    }

    public static function filter(string $term): array
    {
        return ['intent'=>'catalog','query'=>$term,'brand'=>'','min_price'=>0,'max_price'=>0,
            'sort'=>'relevance','offers'=>false,'new_only'=>false];
    }
}
