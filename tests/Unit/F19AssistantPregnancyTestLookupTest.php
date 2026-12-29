<?php
namespace Tests\Unit;

use App\Services\F19Assistant\Conversation;
use App\Services\F19Assistant\NamedProductQuery;
use PHPUnit\Framework\TestCase;

final class F19AssistantPregnancyTestLookupTest extends TestCase
{
    public function test_commercial_requests_are_allowed(): void
    {
        foreach (['Vendete test gravidanza?', 'Test di gravidanza', 'Avete un test di gravidanza?',
            'Quanto costa un test di gravidanza?', 'Test per la gravidanza', 'Cerco test gravidanza'] as $message) {
            self::assertTrue(NamedProductQuery::pregnancyTestLookup($message), $message);
            self::assertNull(Conversation::privateOrMedical($message));
            self::assertSame('test gravidanza', NamedProductQuery::extract($message));
        }
        foreach (['CLEARBLUE TEST GRAVIDANZA 2PZ', 'Test di gravidanza digitale', 'Test per la gravidanza 1 pz'] as $product) {
            self::assertTrue(NamedProductQuery::matches($product, 'test gravidanza'));
        }
        self::assertFalse(NamedProductQuery::matches('Test ovulazione', 'test gravidanza'));
    }

    public function test_medical_and_private_requests_still_blocked(): void
    {
        foreach (['Sono incinta, vendete test gravidanza?', 'Quando fare il test di gravidanza?',
            'Come si usa il test di gravidanza?', 'Vendete test gravidanza? Ho sintomi',
            'Ho fatto un test di gravidanza ed è positivo', 'Test gravidanza 3331234567'] as $message) {
            self::assertFalse(NamedProductQuery::pregnancyTestLookup($message), $message);
            self::assertNotNull(Conversation::privateOrMedical($message));
        }
    }
}
