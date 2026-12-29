<?php

namespace App\Services\F19Assistant;

/**
 * Deterministic FAQ routing: no database, network, token consumption or AI.
 * Require a topic signal AND a vocabulary compatible with informational
 * questions. Unknown product/brand words keep the existing catalogue flow.
 */
final class FaqRouter
{
    private const EXACT = [
        'hello'=>['ciao','salve','buongiorno','buonasera','hello','grazie','grazie mille','buona giornata'],
        'shipping'=>['spedizioni','spedizione','costi di spedizione','costi di spedizioni','quanto costa la spedizione','spedizione gratuita','tempi di spedizione','consegna'],
        'payments'=>['pagamenti','metodi di pagamento','come posso pagare','paypal','bonifico','contrassegno','apple pay','google pay'],
        'returns'=>['resi','reso','politica di reso','come fare un reso','rimborso'],
        'coupons'=>['coupon','codici sconto','coupon attivi','codice sconto','buono sconto'],
        'contact'=>['contatti','assistenza','parlare con un operatore'],
        'orders'=>['traccia ordine','traccia il mio ordine','traccia il tuo ordine','traccia il mio pacco','stato ordine','stato del mio ordine','dove e il mio ordine','i miei ordini','tracking'],
        'privacy'=>['privacy','privacy policy','cookie policy','preferenze cookie'],
    ];

    // Public contact questions only. Anchored exact phrases, no personal
    // details, phone numbers, emails, addresses or other user content.
    private const PUBLIC_CONTACT = [
        'numero di telefono','numero telefono','numero di telefono farmacia',
        'numero di telefono della farmacia','telefono della farmacia','telefono farmacia',
        'qual e il vostro numero di telefono','qual e il numero di telefono della farmacia',
        'mi date il vostro numero di telefono','mi date il numero di telefono',
        'avete un numero di telefono','come posso contattarvi telefonicamente',
        'qual e il vostro telefono','il vostro telefono','telefono',
        'qual e il vostro indirizzo','indirizzo della farmacia','indirizzo farmacia',
        'qual e il vostro indirizzo email','qual e la vostra email','email della farmacia',
        'email farmacia','la vostra email','vostro indirizzo email',
        'qual e il vostro indirizzo di posta elettronica','contatto email',
    ];

    // Correct only known, unambiguous misspellings; never fuzzy-match an
    // arbitrary product name against generic keywords.
    private const TYPOS = [
        'spedizone'=>'spedizione','spedizine'=>'spedizione','spedizzione'=>'spedizione',
        'spedizoni'=>'spedizioni','spedizonee'=>'spedizione',
        'spedizonei'=>'spedizioni','spedezione'=>'spedizione','speddizione'=>'spedizione',
        'spedizoini'=>'spedizioni','consegnaaa'=>'consegna',
        'consegnia'=>'consegna','corere'=>'corriere','corriera'=>'corriere',
        'pagemento'=>'pagamento','pagameto'=>'pagamento','pagamneto'=>'pagamento',
        'paggamento'=>'pagamento','pagamnti'=>'pagamenti','pagamneti'=>'pagamenti',
        'paypall'=>'paypal','payapl'=>'paypal','bonifco'=>'bonifico','bonifcio'=>'bonifico',
        'contrasegno'=>'contrassegno','contrassegnoi'=>'contrassegno',
        'rimborsoo'=>'rimborso','rimbroso'=>'rimborso','restituzone'=>'restituzione',
        'coupn'=>'coupon','cupon'=>'coupon','coupoon'=>'coupon','scontto'=>'sconto',
        'assitenza'=>'assistenza','assistena'=>'assistenza','contati'=>'contatti',
        'traking'=>'tracking','trakking'=>'tracking','traciamento'=>'tracciamento',
        'ordne'=>'ordine','ordnie'=>'ordine','privay'=>'privacy','cooke'=>'cookie',
    ];

    // A conservative shared vocabulary for ordinary questions. Catalogue
    // verbs like "cerca", "mostrami", product names, brands and units such as
    // mg/ml are deliberately absent.
    private const COMMON = 'a ad al allo alla ai agli alle all anche ancora adesso allora altro altra altre altri
        avrei avere abbiamo avete ha hai hanno ciao salve buongiorno buonasera hello grazie mille per favore
        gentilmente cortesemente buongiorno buonasera buono buona giorno sera
        che chi come cosa quale quali qual cui quanto quanta quanti quante quando dove perche
        di del della delle dei degli dello dall dagli dalla dalle dal da d in nel nello nella nelle nei negli n
        con senza su sul sulla sulle sui sugli sull tra fra o oppure e ed se non si no gia proprio
        il lo la i le gli l un uno una un altra questo questa questi queste quello quella quelli quelle
        mio mia miei mie tuo tua tuoi tue vostro vostra vostri vostre
        mi ti ci vi me te voi io noi lei loro
        posso puo possono potete possiamo potrei potrebbe potreste
        fare faccio fate fanno fa fatto sapere sapete saper
        vorrei volevo voglio vi chiedo chiedere chiedo dire dirmi dite dirmelo spiegare spiegarmi
        serve servono necessario necessaria necessari necessarie
        c e ce sono sia essere stato stata stati state viene vengono
        funziona funzionano funzionamento possibile previsto prevista previsti previste
        bisogna devo devono dobbiamo dovrei
        disponibile disponibili disponibilita attivo attiva attivi attive valida valido validi valide
        online sito farmacia farmacia19 vostro sito
        costo costi costa costano costerebbe prezzo prezzi importo importi totale totali euro
        gratuito gratuita gratuiti gratuite gratis minimo minima massima massimo soglia cifra
        sopra sotto oltre almeno fino piu meno da quanto in base
        ordine ordini acquisto acquisti acquistare articolo articoli prodotto prodotti
        oggi domani giorni giorno ora ore subito sempre normalmente solitamente
        info informazioni dettagli condizioni regole modalita metodo metodi politica policy generale
        applica applicano applicare incluso inclusa compreso compresa
        pagamento pagare pago paga pagate pagano spesa spese spendere spendo spendete
        italia italiana italiano nazionale';

    private const VOCABULARY = [
        'shipping'=>'spedizione spedizioni spedire spedite spedisce spediscono spedisco spedito spedita spediti spedite
            consegna consegnare consegnate consegnato consegnata consegne corriere corrieri trasporto trasporti
            tempi tempo tempistiche arrivo arriva arrivano arrivare pacco pacchi domicilio destinazione
            mette mettono impiega impiegate impiegano richiede richiedono vuole vogliono lavorativi lavorativo
            postali postale nazionale estero europa province isole sicilia sardegna roma milano territorio supplemento supplementi',
        'payments'=>'pagamento pagamenti pagare pago pagate pagano pagato pagata
            carta carte credito debito prepagata prepagate paypal bonifico bonifici anticipato anticipata
            contrassegno contanti nexi visa mastercard maestro vpay apple google pay
            rate rata rateale alla momento consegna cassa checkout accettate accettati accettato accetta accettate
            autorizzare addebitato addebito saldare saldo',
        'returns'=>'reso resi restituzione restituzioni restituire restituisco restituito restituita rimborso rimborsi
            rimborsare rimborsate rimborsato rimborsata recesso diritto sostituire sostituzione
            periodo termini termine scadenza giorni lavorativi aperto aperta confezione',
        'coupons'=>'coupon codice codici sconto sconti buono buoni voucher promozione promozioni promozionale
            offerta offerte offerte riservato riservati inserire inserisco inserito inserita carrello
            valido valida validi valide validita applicabile applicabili scaduto scaduta scadenza cumulabile cumulabili
            attivare utilizzare uso usare ottenere ottengo funzionante funzionanti',
        'contact'=>'contatto contatti contattare contattarvi contattarci contatto contattato assistenza servizio
            clienti cliente operatore operatori parlare parlo parlare farmacista farmacia
            recapito recapiti orari orario apertura chiusura aperti aperto chiusi chiuso
            telefonicamente telefono email mail indirizzo numero whatsapp',
        'orders'=>'traccia tracciare traccio tracciate tracciamento tracking track pacco pacchi spedizione spedito spedita spedito
            consegna consegnato consegnata arriva arrivato arrivata arrivare ricevuto ricevuta ricevere
            partito partita partenza partite ordine ordini stato stati avanzamento seguire seguo elenco lista
            vedere visualizzare consultare trovare controllare verificare controllo elenco storico pagina profilo account area personale',
        'privacy'=>'privacy cookie cookies informativa informative dati personali trattamento preferenze consenso consensi
            statistica statistiche personalizzate anonime protezione revocare revoca modificare modifica cancellare
            accettare accetto rifiutare rifiuto disattivare attivare gestione gestire salva salvare',
    ];

    private const SIGNALS = [
        'shipping'=>'\b(?:spedizion[ei]|spedire|spedite|spedisce|spediscono|spedisco|consegn[ae]|consegnare|consegnate|corrier[ei]|trasport[oi]|spese postali|tempi di arrivo)\b',
        'payments'=>'\b(?:pagament[oi]|pagare|pago|pagate|pagano|paypal|bonific[oi]|contrassegno|nexi|visa|mastercard|maestro|vpay|apple pay|google pay|carta di credito|carta di debito|rateale|pago a rate|accettat[ei] (?:la |le )?cart[ae])\b',
        'returns'=>'\b(?:res[oi]|restituzion[ei]|restituire|restituisco|rimbors[oi]|rimborsare|rimborsate|recesso)\b',
        'coupons'=>'\b(?:coupon|codic[ei] sconto|buon[oi] sconto|voucher|avete sconti|ci sono sconti|avete offerte|ci sono offerte|come funzionano le offerte|avete promozioni|ci sono promozioni)\b',
        'contact'=>'\b(?:contatt[oi]|contattarvi|contattarci|contattare|assistenza|operator[ei]|recapit[oi]|orari di apertura|parlare con un farmacista)\b',
        'orders'=>'\b(?:tracciare|traccia|traccio|tracciate|tracciamento|tracking|stato (?:del |di |del mio |dell |di un )?ordine|(?:mio|miei) ordin[ei]|mio pacco|dove (?:e |sta )?(?:il )?pacco|dove (?:e |sta )?(?:il )?ordine|vedere gli ordini|storico ordini)\b',
        'privacy'=>'\b(?:privacy|cookies?|informativa|dati personali|preferenze cookie|consenso|consensi)\b',
    ];

    public static function normalize(string $message): string
    {
        $message=mb_strtolower($message,'UTF-8');
        $message=strtr($message,[
            'à'=>'a','á'=>'a','è'=>'e','é'=>'e','ì'=>'i','í'=>'i',
            'ò'=>'o','ó'=>'o','ù'=>'u','ú'=>'u','€'=>' euro ',
        ]);
        $message=trim(preg_replace('/[^\p{L}\p{N}]+/u',' ',$message)??'');
        if($message==='')return '';
        $tokens=explode(' ',$message);
        foreach($tokens as &$token) $token=self::TYPOS[$token]??$token;
        unset($token);
        return implode(' ',$tokens);
    }

    public static function publicContactQuestion(string $message): bool
    {
        return in_array(self::normalize($message),self::PUBLIC_CONTACT,true);
    }

    public static function topics(string $message): array
    {
        $m=self::normalize($message);
        if($m==='' || preg_match('/\b\d{5,}\b/u',$m))return [];
        if(self::publicContactQuestion($message))return ['contact'];
        foreach(self::EXACT as $topic=>$phrases) if(in_array($m,$phrases,true))return [$topic];

        $tokens=explode(' ',$m);
        if(count($tokens)>45)return [];
        $topics=[];
        foreach(self::SIGNALS as $topic=>$signal) if(preg_match('~'.$signal.'~u',$m))$topics[]=$topic;

        $cashOnDelivery=preg_match('/\b(?:pagare|pago|pagamento|contanti) (?:in contanti )?(?:alla|al momento della) consegna\b/u',$m);
        if($cashOnDelivery && !in_array('payments',$topics,true))$topics[]='payments';
        if($cashOnDelivery && !preg_match('/\b(?:spedizion[ei]|corrier[ei]|trasport[oi]|tempi|tempistiche)\b/u',$m)) {
            $topics=array_values(array_diff($topics,['shipping']));
        }

        // "Quanto pago per la consegna?" refers to a shipping price, not
        // payment methods. Keep an explicit second payment request if present.
        if(in_array('shipping',$topics,true) && in_array('payments',$topics,true)
            && !$cashOnDelivery && !preg_match('/\b(?:pagament[oi]|paypal|bonific[oi]|contrassegno|nexi|visa|mastercard|maestro|vpay|apple pay|google pay|cart[ae]|rate)\b/u',$m)) {
            $topics=array_values(array_diff($topics,['payments']));
        }
        // Tracking a personal parcel or order takes precedence over generic
        // shipping costs unless the user also asks about prices/times.
        if(in_array('orders',$topics,true) && in_array('shipping',$topics,true)
            && !preg_match('/\b(?:cost[oi]|costa|prezz[oi]|gratis|gratuit[aoei]|tempi|tempistiche|supplement[oi])\b/u',$m)) {
            // Keep the shipping vocabulary for the order flow too.
            $topics=array_values(array_diff($topics,['shipping']));
            $extra=self::VOCABULARY['shipping'];
        } else $extra='';
        if(!$topics)return [];

        $words=self::COMMON.' '.$extra;
        foreach($topics as $topic)$words.=' '.self::VOCABULARY[$topic];
        $allowed=array_fill_keys(preg_split('/\s+/u',trim($words))?:[],true);
        foreach($tokens as $token) {
            if(isset($allowed[$token]))continue;
            // Small numbers may be price thresholds or delivery durations.
            // Longer identifiers are rejected before topic matching.
            if(preg_match('/^\d{1,4}$/D',$token))continue;
            return []; // unfamiliar word = do not hijack catalogue or mixed requests.
        }
        return $topics;
    }
}
