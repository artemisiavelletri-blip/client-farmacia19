<?php
namespace Tests\Unit;
use PHPUnit\Framework\TestCase;
use App\Services\F19Assistant\{Conversation,Classifier};

class F19AssistantTest extends TestCase {
    public function test_commercial_request_is_allowed_and_medical_advice_blocked(): void {
        $this->assertNull(Conversation::privateOrMedical('Creme viso Rilastil sotto 30 euro'));
        $this->assertSame(Conversation::MEDICAL,Conversation::privateOrMedical('Ho mal di testa, cosa posso prendere?'));
        $this->assertSame(Conversation::PRIVATE,Conversation::privateOrMedical('La mia email è prova@example.com'));
    }
    public function test_deterministic_faq(): void {
        $this->assertSame('shipping',Conversation::topic('Quanto costa la spedizione?'));
        $this->assertNull(Conversation::topic('crema viso'));
    }
    public function test_normalize_valid_filters_and_reject_unknown_intent(): void {
        $r=Classifier::normalize(['intent'=>'catalog','query'=>'crema viso','brand'=>'Rilastil','max_price'=>30,
            'min_price'=>0,'sort'=>'price_asc','offers'=>false]);
        $this->assertSame(30.0,$r['max_price']);
        $this->assertSame('price_asc',$r['sort']);
        $this->expectException(\RuntimeException::class);
        Classifier::normalize(['intent'=>'sql']);
    }
}
