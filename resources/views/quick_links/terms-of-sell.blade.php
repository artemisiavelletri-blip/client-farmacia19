@extends('master')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/f19-privacy.css') }}?v=2">
@endsection

@section('content')
<main class="main f19-privacy-page f19-info-page">
    <div class="container f19-privacy-shell">
        <header class="f19-privacy-hero">
            <div class="f19-privacy-hero-icon" aria-hidden="true"><i class="far fa-file-invoice"></i></div>
            <div>
                <h1>Condizioni di vendita</h1>
                <p>Informazioni sulle condizioni applicate agli ordini Farmacia19.</p>
            </div>
        </header>
        <nav class="f19-privacy-nav f19-info-nav" aria-label="Indice della pagina">
            <a href="#f19-info-1">Prezzi e disponibilità</a>
            <a href="#f19-info-2">Conferma ordini</a>
            <a href="#f19-info-3">Responsabilità</a>
            <a href="#f19-info-4">Evasione ordini</a>
            <a href="#f19-info-5">Consegna</a>
            <a href="#f19-info-6">Costi di spedizione</a>
            <a href="#f19-info-7">Pagamenti</a>
            <a href="#f19-info-8">Diritto di recesso</a>
            <a href="#f19-info-9">Privacy</a>
            <a href="#f19-info-10">Dati sociali</a>
        </nav>
        <article class="f19-privacy-card">
            <div class="f19-privacy-content">
                <p class="f19-privacy-lead"><i>Il nostro principale obiettivo é offrire prodotti di qualità ad un prezzo chiaro e vantaggioso. Ma non basta se le condizioni per l'acquisto del prodotto non sono semplici e comprensibili da tutti.</i></p>
                <section class="f19-privacy-section f19-info-section" id="f19-info-1">
                    <h2>Prezzi, contenuto e disponibilità dei prodotti</h2>
                    <p><b>Tutti i prezzi indicati nel sito includono l'IVA.</b></p>
                    <p>I prezzi e le disponibilità indicate nel presente catalogo si intendono salvo esaurimento delle scorte e sono soggetti a variazioni per cause di mercato o altro. Sconti, buoni acquisto e promozioni non sono mai cumulabili. Le immagini mostrate nel sito Internet sono del tutto indicative e potrebbero differire anche in modo significativo dal prodotto effettivamente disponibile.</p>
                </section>
                <section class="f19-privacy-section f19-info-section" id="f19-info-2">
                    <h2>Validità dei prezzi e conferma d'ordine via email</h2>
                    <p>Inviando il modulo d'ordine riceverete una conferma d'ordine automatica via email. Tale conferma d'ordine ha l'unico scopo di notificare il ricevimento dell'ordine elettronico e non costituisce formale accettazione dell'ordine. Il prezzo applicato sarà quello fissato al momento dell'ordine. E' tuttavia possibile che alcune offerte o articoli siano nel frattempo esauriti o abbiano subito variazioni di prezzo particolarmente rilevanti. Ci riserviamo in tal caso di contattarvi nel più breve tempo possibile per annullare l'ordine (senza penali per entrambe le parti) ed eventualmente proporvi un prodotto alternativo.</p>
                </section>
                <section class="f19-privacy-section f19-info-section" id="f19-info-3">
                    <h2>Responsabilità</h2>
                    <p>Si intende che Farmacia19 non assume alcuna responsabilità inerente all'utilizzo che il cliente intende fare della merce acquistata. In caso di merce difettosa o non funzionante Farmacia19 avrà il solo onere della riparazione o sostituzione a sua discrezione. In nessun caso Farmacia19 sarà ritenuta responsabile per mancati guadagni dovuti all'impossibilità di utilizzare i prodotti acquistati.</p>
                </section>
                <section class="f19-privacy-section f19-info-section" id="f19-info-4">
                    <h2>Evasione degli ordini</h2>
                    <p>Se non diversamente indicato, ci riserviamo di inviare i prodotti disponibili e successivamente i prodotti non in stock senza ulteriori addebiti per il cliente. Se invece l'evasione parziale é esplicitamente richiesta dal cliente egli dovrà assumersi l'onere della spedizione aggiuntiva.</p>
                    <p>La mancanza di prodotti o parti di essi nella confezione o ancora il loro eventuale danneggiamento durante il trasporto devono essere dichiarati entro 2 giorni dal ricevimento del pacco (anche a mezzo email).</p>
                </section>
                <section class="f19-privacy-section f19-info-section" id="f19-info-5">
                    <h2>Modalità e tempi di consegna</h2>
                    <p>Farmacia19 spedisce a mezzo Corriere espresso SDA, che offre da sempre un servizio veloce e garantito.</p>
                    <p>I tempi medi di spedizione sono 1-2 giorni lavorativi, ma questi possono variare per cause di forza maggiore come condizioni atmosferiche e scioperi.</p>
                    <p>Le consegne vengono effettuate dal lunedì al venerdì, nel normale orario di ufficio, escluse le festività nazionali, recapitando i prodotti all'indirizzo specificato al momento dell'ordine.</p>
                    <p>E' molto importante, in fase di acquisto, indicare un indirizzo di email valido, in modo da permettere al corriere di comunicare la presa in carico della spedizione e ottimizzare così le modalità di consegna.</p>
                </section>
                <section class="f19-privacy-section f19-info-section" id="f19-info-6">
                    <h2>Costi di spedizione</h2>
                    <p>Farmacia19 applica i seguenti costi di spedizione validi solo per l'Italia:</p>
                    <h3>Corriere espresso</h3>
                    <p>Per importi fino a 49.90 €: 5.9 €<br>
                        Per importi oltre 49.90 €: Gratis</p>
                </section>
                <section class="f19-privacy-section f19-info-section" id="f19-info-7">
                    <h2>Modalità e Termini di pagamento</h2>
                    <h3>Contrassegno</h3>
                    <p>Il pagamento avviene al momento della consegna della merce solo mediante contante.</p>
                    <p>Il contrassegno prevede un contributo spesa per la gestione dell'incasso da parte del corriere.</p>
                    <h3>Bonifico bancario anticipato</h3>
                    <p>Contestualmente all'email automatica di conferma di ricevimento dell'ordine, invieremo gli estremi per il bonifico bancario da effettuarsi prima della partenza della merce. Per velocizzare il processo di spedizione è opportuno inviare copia del bonifico effettuato.</p>
                    <h3>Carta di credito</h3>
                    <p>Questo metodo di pagamento permette di utilizzare la carta di credito acquistando in totale sicurezza.</p>
                    <p>Al momento della conferma d’ordine, ti basterà selezionare l’opzione di pagamento "Carta di credito o Paypal", per essere direttamente trasferito sul sito di PAYPAL, seziona quindi il link "Non hai un conto Paypal?".</p>
                    <p>Le carte di credito accettate sono: tutte le carte dei circuiti VISA E MASTERCARD, AMERICAN EXPRESS, DISCOVER E CARTA AURA.</p>
                    <p>Sono accettati anche i pagamenti tramite POSTEPAY, tutte le carte ricaricabili operanti all’interno del circuito VISA ELECTRON e le carte ricaricabili PAYPAL.</p>
                    <p>In nessun momento della procedura di acquisto siamo in grado di conoscere le informazioni relative alla carta di credito dell'acquirente o a altre modalità scelte all'interno del wallet di PayPal.</p>
                    <h3>Paypal</h3>
                    <p>Paypal è un altro metodo di pagamento online assolutamente sicuro che ti permetterà di effettuare il pagamento dell’ordine accedendo direttamente al tuo account. I dati relativi al tuo conto e alla tua carta di credito saranno gestiti direttamente da Paypal, che ci fornirà semplicemente una comunicazione via mail dopo che sarà stato effettuato il pagamento.</p>
                    <p>Al momento della conferma d’ordine, ti basterà selezionare l’opzione di pagamento "Carta di credito o Paypal", per essere direttamente trasferito sul sito di PAYPAL, inserisci quindi l'email e la password per accedere al tuo conto Paypal e completare il pagamento.</p>
                </section>
                <section class="f19-privacy-section f19-info-section" id="f19-info-8">
                    <h2>Restituzione della merce e diritto di recesso</h2>
                    <p>Qualora il Cliente sia un "consumatore" (ossia una persona fisica che agisce per scopi estranei all'attività imprenditoriale, commerciale, artigianale o professionale eventualmente svolta), ha diritto, ai sensi e per gli effetti del D. Lgs. 206/2005  aggiornato dal Codice del Consumo in attuazione della direttiva 2011/83/UE sui diritti dei consumatori in vigore dal 14 giugno 2014, di recedere dai Contratti di Compravendita entro 14 giorni dalla data di ricevimento dei Prodotti oggetto dei Contratti di Compravendita. Il Diritto di recesso deve essere esercitato dal Cliente inviando a Farmacia19 una comunicazione scritta, a mezzo e-mail all'indirizzo indicato nella pagina dei Contatti, contenente:</p>
                    <ul class="f19-info-list">
                        <li>la manifestazione di volontà di avvalersi del diritto di recesso;</li>
                        <li>l’indicazione del numero d'ordine che ha dato luogo al Contratto di Compravendita dal quale intende recedere.</li>
                    </ul>
                    <p>In caso di esercizio da parte del Cliente del diritto di recesso:</p>
                    <ul class="f19-info-list">
                        <li>il Cliente deve restituire i Prodotti entro 14 giorni dalla data della comunicazione di recesso;</li>
                        <li>tutti i costi connessi alla restituzione dei Prodotti sono interamente a carico dei Clienti;</li>
                        <li>Farmacia19 si impegna a rimborsare il Prezzo nel minor tempo possibile, e comunque entro 14 giorni dalla data di ricevimento della comunicazione di recesso a condizione che:</li>
                        <li>i prodotti siano stati restituiti e siano integri;</li>
                        <li>sia restituito anche l’imballaggio/confezione originale dei prodotti e lo stesso sia integro;</li>
                        <li>siano restituiti anche eventuali accessori e gli stessi siano integri;</li>
                        <li>i prodotti non siano stati utilizzati in maniera diversa da quella necessaria per stabilirne la natura, le caratteristiche e il funzionamento;</li>
                        <li>Farmacia19 comunicherà al Cliente le modalità di rimborso del prezzo e potrà, a tal fine, richiedere al Cliente i suoi dati bancari (IBAN e intestatario del c/c).</li>
                    </ul>
                    <p>Nel caso in cui il prodotto sia deteriorato o danneggiato Farmacia19 rimborserà comunque il prodotto, ma al prezzo diminuito del deprezzamento causato dal cliente.</p>
                </section>
                <section class="f19-privacy-section f19-info-section" id="f19-info-9">
                    <h2>Informazioni a tutela della privacy</h2>
                    <p>Farmacia19, ai sensi del DL n. 196 del 30 giugno 2003 recante disposizioni a "Tutela delle persone e di altri soggetti rispetto al trattamento dei dati personali", La informa di quanto segue:</p>
                    <p>I dati da Lei forniti (in prosieguo i "Dati") nelle apposite rubriche del Sito, potranno formare oggetto di raccolta, registrazione, organizzazione, conservazione, elaborazione, modificazione, selezione, estrazione, raffronto, utilizzo, interconnessione, blocco, comunicazione, diffusione, cancellazione e distruzione ("il Trattamento"), nel rispetto della Legge e degli obblighi di riservatezza.</p>
                    <p>I Dati saranno trattati per le finalità di seguito indicate, anche connesse e strumentali all'attività di Farmacia19, in particolare: attività contabili, fiscali, commerciali e amministrative.</p>
                    <p>Eventuali attività di marketing, promozionali, invio di materiale pubblicitario ed informativo, attività dirette di vendita o di collocamento di prodotti o servizi saranno svolte solo se esplicitamente indicato nella scheda di registrazione.</p>
                    <p>In relazione alle indicate finalità, il Trattamento dei Dati avverrà attraverso strumenti informatici e/o telematici, ovvero su supporto cartaceo, e comunque mediante strumenti idonei a garantirne la sicurezza e la riservatezza.</p>
                    <p>Società titolare del trattamento dei dati è la stessa Farmacia19.</p>
                    <p>I Dati potranno essere comunicati, per le finalità di Trattamento sopra elencate, a persone fisiche o giuridiche, enti o consorzi, nominati da Farmacia19 per fornire servizi elaborativi, strumentali o di supporto a quelli di Farmacia19, in particolare: società che svolgono servizi informatici, contabili, commerciali, gestionali, assicurativi, bancari e finanziari, periti, consulenti, legali, organismi associativi, amministrazioni pubbliche, università e centri di ricerca.</p>
                    <p>Potranno altresì essere comunicati a società controllate e/o collegate, anche indirettamente, a Farmacia19. Un elenco dettagliato dei soggetti ai quali i dati possono essere comunicati è disponibile presso gli uffici di Farmacia19. I Dati potranno essere trasferiti all'estero.</p>
                    <p>Farmacia19 la informa altresì che, in relazione al predetto Trattamento, lei potrà esercitare i diritti previsti dalla legge, tra cui, in particolare, il diritto di conoscere i Suoi dati personali registrati, ottenerne l'aggiornamento, la rettifica o l'integrazione, opporsi a trattamenti di dati illegittimi o effettuati per fini di informazione commerciale, invio di materiale pubblicitario, vendite dirette, comunicazione commerciale interattiva.</p>
                    <p>Parte di queste modifiche potranno essere effettuate attraverso questa stessa scheda di registrazione on line. Per modifiche non consentite on line potrà rivolgersi a Farmacia19.</p>
                </section>
                <section class="f19-privacy-section f19-info-section" id="f19-info-10">
                    <h2>Dati sociali</h2>
                    <p>Farmacia Artemisia di Montecuollo Dott. Angelo snc - Via Lata, 241 - 00049 Velletri (RM) - Partita IVA 10747041001 - C.C.I.A.A.  N.  - Tel. 3890634591 - email <a href="mailto:info@farmaciartemisia.it">info@farmaciartemisia.it</a></p>
                </section>
            </div>
        </article>
    </div>
</main>
@endsection
