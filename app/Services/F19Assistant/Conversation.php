<?php
namespace App\Services\F19Assistant;

class Conversation {
    public const MEDICAL='Posso aiutarti a trovare prodotti nel catalogo e confrontare prezzi e formati. Per indicazioni mediche, farmaci o sintomi, rivolgiti al farmacista o al medico.';
    public const PRIVATE='Per proteggere la tua privacy, non inviare dati personali, ricette, dati sanitari, recapiti o numeri d’ordine. Puoi usare la chat per informazioni generali e ricerche nel catalogo.';
    // Filtro preventivo, non esaustivo. Nessuna chat libera generata dall'IA.
    public static function privateOrMedical(string $message): ?string {
        if(preg_match('/(?:[\w.+-]+@[\w.-]+\.[a-z]{2,}|\b[A-Z]{6}[0-9]{2}[A-Z][0-9]{2}[A-Z][0-9]{3}[A-Z]\b|\b(?:telefono|cellulare|indirizzo|codice fiscale|mi chiamo|abito|numero (?:di )?ordine|password|ricetta|diagnosi)\b|(?:\+39\s*)?\b3\d{2}[ .-]?\d{3}[ .-]?\d{4}\b)/iu',$message))return self::PRIVATE;
        if(preg_match('/\b(?:ho mal(?:e)?|soffro|sono incinta|gravidanza|allattamento|sintom[oi]|dosagg[io]+|posologia|controindicazion[ei]|interazion[ei]|terapi[ae]|curare|effetti collaterali|prendo|assumo|quante volte|quante compresse|quale farmaco|mal di|febbre|dolore|diabete|allergi[ae]|eczema|dermatite|acne|pressione alta)\b/iu',$message))return self::MEDICAL;
        return null;
    }
    public static function topic(string $message): ?string {
        $m=mb_strtolower(trim($message," \t\n\r?!.,"));
        if(in_array($m,['ciao','salve','buongiorno','buonasera','hello','grazie'],true))return 'hello';
        // Match only known, unambiguous FAQ shortcuts (no paid call).
        foreach(['shipping'=>['spedizioni','costi di spedizione','quanto costa la spedizione','spedizione gratuita','tempi di spedizione'],
            'payments'=>['pagamenti','metodi di pagamento','come posso pagare'],
            'returns'=>['resi','politica di reso','come fare un reso'],
            'coupons'=>['coupon','codici sconto','coupon attivi'],
            'contact'=>['contatti','assistenza','parlare con un operatore'],
            'orders'=>['traccia ordine','traccia il mio ordine','traccia il tuo ordine','traccia il mio pacco','stato ordine','stato del mio ordine','dove è il mio ordine','i miei ordini'],
            'privacy'=>['privacy','privacy policy']] as $topic=>$patterns)
            if(in_array($m,$patterns,true))return $topic;
        return null;
    }
    public static function answer(string $topic, object $settings): array {
        $origin=rtrim(config('f19-assistant.site_url'),'/');
        $paths=['shipping'=>['/modalita-costi-spedizione','Modalità e costi di spedizione'],
            'payments'=>['/pagamenti-accettati','Pagamenti accettati'],
            'returns'=>['/returns-policy','Politica di reso'],
            'coupons'=>['/shop-search/offerts','Offerte disponibili'],
            'contact'=>['/contact','Contattaci'],
            'orders'=>['/order-list','Traccia il mio ordine'],
            'privacy'=>['/privacy-policy','Privacy policy']];
        if($topic==='medical')return ['text'=>self::MEDICAL,'links'=>[['label'=>'Contatta la farmacia','url'=>$origin.'/contact']]];
        if($topic==='hello')return ['text'=>$settings->welcome,'links'=>[]];
        if(!isset($paths[$topic]))return ['text'=>'Posso cercare prodotti, prezzi, offerte e informazioni sul sito. Per altre richieste contatta la nostra assistenza.','links'=>[['label'=>'Contattaci','url'=>$origin.'/contact']]];
        $faq=Settings::faq($settings);
        $default=match($topic){
            'shipping'=>'La spedizione standard in Italia costa 5,90 € ed è gratuita per ordini oltre 49,90 €. Verifica nel carrello le eventuali condizioni particolari e la pagina spedizioni.',
            'payments'=>'Puoi pagare con carta, PayPal, bonifico anticipato o contrassegno, secondo le opzioni disponibili al checkout.',
            'returns'=>'Consulta le condizioni di reso nella pagina dedicata.',
            'coupons'=>'Puoi consultare le offerte del sito. La validità dei coupon viene verificata nel carrello; non mostro codici riservati.',
            'orders'=>'Puoi consultare i tuoi ordini e verificarne lo stato nella tua area personale. Apri l’elenco degli ordini e seleziona quello che vuoi tracciare. Non inserire qui il numero dell’ordine.',
            'privacy'=>'Consulta le informative sul trattamento dei dati personali.',
            default=>'Per ricevere assistenza direttamente dalla farmacia, visita la pagina Contatti.',
        };
        return ['text'=>trim((string)($faq[$topic]??''))?:$default,'links'=>[['label'=>$paths[$topic][1],'url'=>$origin.$paths[$topic][0]]]];
    }
}
