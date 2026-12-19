<?php

namespace App\Services;

use Illuminate\Support\Str;

final class RelatedProductText
{
    // Elimina markup, blocchi non testuali e avvertenze di routine; non modifica
    // la descrizione originale nel database o nella scheda prodotto.
    public static function clean(string $html): string
    {
        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $html = preg_replace('~<(script|style|noscript)\b[^>]*>.*?</\1\s*>~isu', ' ', $html) ?? $html;
        $html = preg_replace('~<[^>]+>~u', ' ', $html) ?? strip_tags($html);
        $html = strip_tags($html);
        $html = preg_replace('~(?:tenere fuori dalla portata dei bambini|non superare la dose giornaliera consigliata|gli integratori non sostituiscono una dieta variata ed equilibrata|conservare in luogo fresco e asciutto)[^.]*\.?~iu', ' ', $html) ?? $html;
        $html = trim(preg_replace('/\s+/u', ' ', $html) ?? $html);
        return mb_substr($html, 0, 10000);
    }

    private const STOP = 'della delle degli dello dalla dalle dagli nella nelle negli alla alle agli con per tra fra del dei dal nel sul una uno che non sono come anche questo questa questi queste quali ogni tutti tutte prodotto prodotti confezione capsule compresse bustine flacone flaconi ml mg mcg pezzi grammi modo uso utilizzare ingredienti avvertenze conservare formato descrizione informazioni indicazioni contiene contribuisce puo essere ideale senza base';

    public static function terms(string $text, int $limit = 250): array
    {
        $text = Str::lower(Str::ascii($text));
        preg_match_all('/[a-z]{3,}/', $text, $m);
        $stop = array_fill_keys(explode(' ', self::STOP), true);
        $words = array_values(array_filter($m[0] ?? [], fn ($word) => !isset($stop[$word])));
        return array_slice(array_values(array_unique($words)), 0, $limit);
    }

    public static function descriptionQuery(string $html, array $exclude): array
    {
        $text = self::clean($html);
        $unique = self::terms($text);
        $normal = Str::lower(Str::ascii($text));
        preg_match_all('/[a-z]{3,}/', $normal, $m);
        $count = array_count_values($m[0] ?? []);
        $terms = array_values(array_diff($unique, $exclude));
        // Equilibra termini frequenti e ordine di comparsa; evita query enormi.
        usort($terms, fn ($a,$b) => min(3,$count[$b] ?? 0) <=> min(3,$count[$a] ?? 0));
        return array_slice($terms, 0, 10);
    }

    public static function similarity(array $a, array $b): float
    {
        if (!$a || !$b) return 0;
        return count(array_intersect($a, $b)) / sqrt(count($a) * count($b));
    }
}
