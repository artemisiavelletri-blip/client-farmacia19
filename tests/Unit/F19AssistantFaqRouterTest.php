<?php

namespace Tests\Unit;

use App\Services\F19Assistant\Conversation;
use PHPUnit\Framework\TestCase;

final class F19AssistantFaqRouterTest extends TestCase
{
    public function test_local_faq_and_catalogue_separation(): void
    {
        $cases = [
            ['Costi di spedizioni', ['shipping']], 
            ['Quanto costa la spedizione?', ['shipping']], 
            ['Quanto pago per la consegna?', ['shipping']], 
            ['Quanto costa la spedizone?', ['shipping']], 
            ['Sopra quale cifra spedite gratis?', ['shipping']], 
            ['Da quanto è gratis la spedizione?', ['shipping']], 
            ['Quanto ci mette il corriere?', ['shipping']], 
            ['In quanti giorni consegnate?', ['shipping']], 
            ['Quanti giorni lavorativi per la spedizione?', ['shipping']], 
            ['Accettate la carta?', ['payments']], 
            ['Come posso pagare con carta?', ['payments']], 
            ['Si può pagare alla consegna?', ['payments']], 
            ['Pagamento in contrassegno', ['payments']], 
            ['Come funziona il pagamento alla consegna?', ['payments']], 
            ['Posso pagare con Paypall?', ['payments']], 
            ['Spedizioni e pagamenti', ['shipping', 'payments']], 
            ['Quali sono i costi di spedizione e i metodi di pagamento?', ['shipping', 'payments']], 
            ['Come posso fare un reso?', ['returns']], 
            ['Posso restituire un prodotto?', ['returns']], 
            ['Ci sono coupon attivi?', ['coupons']], 
            ['Qual è il vostro numero di telefono?', ['contact']], 
            ['Come contattarvi?', ['contact']], 
            ['Dove è il mio pacco?', ['orders']], 
            ['Traccia il mio ordine', ['orders']], 
            ['Come vedere i miei ordini?', ['orders']], 
            ['Come modificare le preferenze cookie?', ['privacy']], 
            ['Mi serve una crema viso con spedizione gratis', []], 
            ['Prezzo Yovis', []], 
            ['Avete offerte su Lierac?', []], 
            ['Consegna Nurofen 200 mg', []], 
            ['Cerca una crema sotto 30 euro', []], 
            ['Traccia ordine 123456', []], 
            ['Il mio telefono è 3331234567', []], 
            ['Quanto pago per una crema viso?', []], 
        ];
        foreach ($cases as [$question, $expected]) {
            self::assertSame($expected, Conversation::topics($question), $question);
        }
    }

    public function test_private_or_medical_gate_is_preserved(): void
    {
        self::assertNull(Conversation::privateOrMedical('Qual è il vostro numero di telefono?'));
        self::assertSame(Conversation::PRIVATE, Conversation::privateOrMedical('Il mio telefono è 3331234567'));
        self::assertSame(Conversation::PRIVATE, Conversation::privateOrMedical('Il mio indirizzo è via Roma'));
        self::assertSame(Conversation::PRIVATE, Conversation::privateOrMedical('numero di ordine 123456'));
        self::assertSame(Conversation::MEDICAL, Conversation::privateOrMedical('Ho mal di testa'));
        self::assertSame(Conversation::MEDICAL, Conversation::privateOrMedical('Quale farmaco posso prendere?'));
    }
}
