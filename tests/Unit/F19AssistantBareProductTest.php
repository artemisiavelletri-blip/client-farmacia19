<?php
namespace Tests\Unit;

use App\Services\F19Assistant\NamedProductQuery;
use PHPUnit\Framework\TestCase;

final class F19AssistantBareProductTest extends TestCase
{
    public function test_bare_and_explicit_names(): void
    {
        foreach ([
            ['Deliderm h pro', 'Deliderm h pro'],
            ['DELIDERM H PRO?', 'DELIDERM H PRO'],
            ['Avete deliderm h pro?', 'deliderm h pro'],
            ['Yovis', 'Yovis'],
            ['Polase Supermag3', 'Polase Supermag3'],
        ] as [$message,$expected]) {
            self::assertSame($expected, NamedProductQuery::extract($message));
        }
        self::assertTrue(NamedProductQuery::matches('Deliderm H Pro 100ml', 'Deliderm h pro'));
        self::assertFalse(NamedProductQuery::matches('Deliderm Lenitiva 50ml', 'Deliderm h pro'));
    }

    public function test_complex_and_followup_requests_are_not_reset(): void
    {
        foreach (['Invece Rilastil', 'Anche Yovis', 'sotto 20', 'Crema viso sotto 30 euro',
            'Deliderm in offerta', 'Quanto costa Deliderm?', 'Cosa mi consigli?'] as $message) {
            self::assertNull(NamedProductQuery::extract($message), $message);
        }
    }
}
