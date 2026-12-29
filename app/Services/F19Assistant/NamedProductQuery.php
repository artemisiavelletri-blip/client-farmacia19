<?php

namespace App\Services\F19Assistant;

/** Only explicit, simple catalogue lookups. No price or medical interpretation. */
final class NamedProductQuery
{
    /** Strictly commercial pregnancy-test queries; never clinical questions. */
    public static function pregnancyTestLookup(string $message): bool
    {
        $m=self::normalize($message);
        return (bool)preg_match('/^(?:(?:ciao|salve|buongiorno|buonasera) )?(?:(?:vendete|avete|avrei bisogno di|cerco|cercavo|sto cercando|vorrei acquistare|posso acquistare|disponete di|quanto costa|quanto costano|qual e il prezzo di|prezzo) )?(?:(?:un|il|i|dei|del|qualche) )?test (?:(?:di|per la|per) )?gravidanza(?: (?:disponibile|disponibili|in magazzino|grazie|per favore))?$/Du',$m);
    }

    public static function extract(string $message): ?string
    {
        if (self::pregnancyTestLookup($message)) return 'test gravidanza';
        $message = trim($message);
        // A product name alone starts a new catalogue lookup too. The caller
        // uses the shared storefront relevance and exact-word fallback
        // before falling back to AI when nothing is recognized.
        if (preg_match('/^(?:(?:ciao|salve|buongiorno|buonasera)[,!:]?\s+)?(?:avete|avresti|avreste|hai|cerco|cercavo|sto cercando|vorrei acquistare|vendete|tenete|mi serve|mi servirebbe|disponete di)\s+(.+?)\s*[?!.]*$/iu', $message, $match)) {
            $candidate = $match[1];
        } else {
            // Do not turn conversational follow-ups into new zero-filter searches.
            if (preg_match('/^(?:invece|anche|e|o|si|sì|no|allora|poi|altro|altri|altra|altre|quanto|quanta|quanti|quante|come|cosa|quale|quali|quando|dove|perche|perché|mi|ti|vorrei|voglio|potete|posso|puoi|fammi|mostrami|trova|ciao|salve|grazie)\b/iu', $message)) {
                return null;
            }
            $candidate = rtrim($message, " \t\n\r?!.");
        }
        $term = trim(preg_replace('/^(?:il|lo|la|i|gli|le|un|una)\s+/iu', '', $candidate) ?? '');
        $term = trim(preg_replace('/\s+(?:in magazzino|disponibile|disponibili|grazie|per favore)\s*$/iu', '', $term) ?? '');
        if ($term === '' || mb_strlen($term) > 85
            || preg_match('/[^\p{L}\p{N}\s.\-+]/u', $term)
            || preg_match('/\b(?:sotto|sopra|entro|budget|euro|prezz[oi]|cost[oi]|economico|economica|offert[ae]|scont[oi]|oppure|invece|alternativ[ae]|miglior[ei]|consigli[oa]|per|con|senza|uso|usare|funziona|serve|spedizion[ei]|pagament[oi]|coupon|scadenza)\b/iu', $term)) {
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
        if ($term === 'test gravidanza') {
            return (bool)preg_match('/\btest (?:(?:di|per la|per) )?gravidanza\b/u', self::normalize($name));
        }
        if ($term === '') return false;
        $nameWords=explode(' ',self::normalize($name));
        // Missing connecting words/letters and a different word order are OK.
        // Match whole normalized tokens here; typo tolerance belongs to shared search.
        foreach (explode(' ',$term) as $word) {
            if (!in_array($word,$nameWords,true)) return false;
        }
        return true;
    }

    public static function filter(string $term): array
    {
        return ['intent'=>'catalog','query'=>$term,'brand'=>'','min_price'=>0,'max_price'=>0,
            'sort'=>'relevance','offers'=>false,'new_only'=>false];
    }
}
