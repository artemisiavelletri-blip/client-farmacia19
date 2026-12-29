<?php
namespace Tests\Unit;

use App\Services\F19Assistant\NamedProductQuery;
use PHPUnit\Framework\TestCase;

final class F19AssistantNamedProductTest extends TestCase
{
    public function test_explicit_name_is_preserved(): void
    {
        self::assertSame('deliderm h pro', NamedProductQuery::extract('Avete deliderm h pro?'));
        self::assertSame('Deliderm H Pro', NamedProductQuery::extract('Buongiorno, avete Deliderm H Pro?'));
        self::assertSame('Deliderm H Pro', NamedProductQuery::extract('Avete il Deliderm H Pro disponibile?'));
        self::assertTrue(NamedProductQuery::matches('DELIDERM H PRO 100ML', 'deliderm h pro'));
        self::assertFalse(NamedProductQuery::matches('Deliderm Lenitiva 50ml', 'deliderm h pro'));
        self::assertFalse(NamedProductQuery::matches('Superdeliderm H Pro', 'deliderm h pro'));
        $filter=NamedProductQuery::filter('deliderm h pro');
        self::assertSame('', $filter['brand']);
        self::assertSame(0, $filter['max_price']);
        self::assertFalse($filter['offers']);
    }

    public function test_complex_requests_remain_in_existing_flow(): void
    {
        foreach (['Avete una crema viso sotto 30 euro?','Avete Deliderm in offerta?',
                 'Avete Deliderm per acne?', 'Avete Deliderm oppure Yovis?',
                 'Invece sotto 20', 'Quanto costa la spedizione?'] as $message) {
            self::assertNull(NamedProductQuery::extract($message), $message);
        }
    }
}
