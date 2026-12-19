<?php

namespace Tests\Unit;

use App\Services\RelatedProductText;
use PHPUnit\Framework\TestCase;

class RelatedProductTextTest extends TestCase
{
    public function test_html_and_repetitive_warning_removed(): void
    {
        $text = RelatedProductText::clean('<p>Crema viso &amp; acido ialuronico.</p><script>noise</script> Non superare la dose giornaliera consigliata.');
        self::assertStringContainsString('acido ialuronico', $text);
        self::assertStringNotContainsString('noise', $text);
        self::assertStringNotContainsString('dose giornaliera', $text);
        self::assertStringNotContainsString('<p>', $text);
    }

    public function test_description_terms_and_similarity(): void
    {
        $query = RelatedProductText::descriptionQuery('<p>Acido ialuronico idratante per pelle secca.</p>', ['acido']);
        self::assertContains('ialuronico', $query);
        self::assertNotContains('acido', $query);
        self::assertGreaterThan(
            RelatedProductText::similarity(['crema','viso','idratante'], ['dentifricio','menta']),
            RelatedProductText::similarity(['crema','viso','idratante'], ['crema','viso','nutriente'])
        );
        self::assertEquals(0, RelatedProductText::similarity([], ['viso']));
    }
}
