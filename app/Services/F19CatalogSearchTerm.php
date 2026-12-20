<?php
namespace App\Services;

/**
 * Do not store arbitrary user text. Only a public vocabulary, a contiguous
 * phrase from an actual catalog title, or a tight single-word typo thereof.
 * No numeric/identity-like strings; return "other" when uncertain.
 */
class F19CatalogSearchTerm
{
    public static function normalise($value): string {
        if (!is_string($value)||strlen($value)>160) return '';
        $s=mb_strtolower(trim(preg_replace('/\s+/u',' ',$value)??''),'UTF-8');
        if (mb_strlen($s)>40 || !preg_match('/\A\p{L}[\p{L} -]{1,39}\z/u',$s)) return '';
        return $s;
    }
    public static function catalogMatch(string $candidate,string $title): bool {
        if ($candidate==='' || self::normalise($candidate)!==$candidate) return false;
        // Exact full words in public catalog, punctuation becomes word boundaries.
        $public=mb_strtolower($title,'UTF-8');
        $public=trim(preg_replace('/[^\p{L}\p{N}]+/u',' ',$public)??'');
        $phrase=trim(preg_replace('/ +/',' ',str_replace('-',' ',$candidate))??'');
        if ($phrase!=='' && str_contains(' '.$public.' ',' '.$phrase.' ')) return true;
        // A near spelling of a long public product token. No free-text sentences.
        if (!preg_match('/\A[a-z]{7,32}\z/D',$candidate)) return false;
        foreach (explode(' ',$public) as $word) {
            if (!preg_match('/\A[a-z]{8,40}\z/D',$word) || substr($candidate,0,6)!==substr($word,0,6)) continue;
            $max=min(strlen($candidate),strlen($word))>=10?3:2;
            if (levenshtein($candidate,$word)<=$max) return true;
        }
        return false;
    }
    public static function fromTitles($raw,array $titles): string {
        $candidate=self::normalise($raw);
        if ($candidate===''||$candidate==='other') return 'other';
        if (F19AnonymousStatistics::term($candidate)!=='other') return $candidate;
        foreach (array_slice($titles,0,12) as $title)
            if (is_string($title)&&self::catalogMatch($candidate,$title)) return $candidate;
        // A typo of one of the fixed public brand/product tokens may be useful even with zero results.
        foreach (F19AnonymousStatistics::TERMS as $term)
            if (self::catalogMatch($candidate,$term) ||
                (preg_match('/\A[a-z]{5,32}\z/D',$candidate) && preg_match('/\A[a-z]{5,32}\z/D',$term)
                && substr($candidate,0,4)===substr($term,0,4) && levenshtein($candidate,$term)===1))
                return $candidate;
        return 'other';
    }
}
