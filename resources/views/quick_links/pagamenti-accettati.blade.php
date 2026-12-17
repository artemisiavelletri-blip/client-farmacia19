@extends('master')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/f19-privacy.css') }}?v=2">
@endsection

@section('content')
<main class="main f19-privacy-page f19-info-page">
    <div class="container f19-privacy-shell">
        <header class="f19-privacy-hero">
            <div class="f19-privacy-hero-icon" aria-hidden="true"><i class="far fa-credit-card"></i></div>
            <div>
                <h1>Pagamenti accettati</h1>
                <p>Le modalità di pagamento disponibili sul sito.</p>
            </div>
        </header>
        <nav class="f19-privacy-nav f19-info-nav" aria-label="Indice della pagina">
            <a href="#f19-info-1">Contrassegno</a>
            <a href="#f19-info-2">Bonifico bancario anticipato</a>
            <a href="#f19-info-3">Carta di credito</a>
            <a href="#f19-info-4">Paypal</a>
        </nav>
        <article class="f19-privacy-card">
            <div class="f19-privacy-content">
                <p class="f19-privacy-lead"><i>Puoi pagare con Paypal, carta di credito, bonifico bancario anticipato e contrassegno.</i></p>
                <p>Farmacia19 accetta le seguenti modalità di pagamento:</p>
                <section class="f19-privacy-section f19-info-section" id="f19-info-1">
                    <h2>Contrassegno</h2>
                    <p>Il pagamento avviene al momento della consegna della merce mediante contante o assegno circolare non trasferibile (in quest'ultimo caso occorre un'autorizzazione preventiva). Il contrassegno prevede un contributo spesa di 2,00 € per la gestione dell'incasso da parte del corriere.</p>
                </section>
                <section class="f19-privacy-section f19-info-section" id="f19-info-2">
                    <h2>Bonifico bancario anticipato</h2>
                    <p>Contestualmente all'email automatica di conferma di ricevimento dell'ordine invieremo gli estremi per il bonifico bancario da effettuarsi prima della partenza della merce.</p>
                    <p>Per velocizzare il processo di spedizione è opportuno inviare copia del bonifico effettuato.</p>
                    <h3 class="f19-info-note">N.B. I bonifici che non risulteranno saldati entro 4gg lavorativi, verranno automaticamente considerati nulli.</h3>
                </section>
                <section class="f19-privacy-section f19-info-section" id="f19-info-3">
                    <h2>Carta di credito</h2>
                    <p>Questo metodo di pagamento permette di utilizzare la carta di credito acquistando in totale sicurezza.</p>
                    <p>Al momento della conferma d’ordine, ti basterà selezionare l’opzione di pagamento "Carta di credito o Paypal", per essere direttamente trasferito sul sito di PAYPAL, seziona quindi il link "Non hai un conto Paypal?".</p>
                    <p>Le carte di credito accettate sono: tutte le carte dei circuiti <b>VISA E MASTERCARD</b>.</p>
                    <p>Sono accettati anche i pagamenti tramite <b>POSTEPAY</b>, tutte le carte ricaricabili operanti all’interno del circuito <b>VISA ELECTRON</b> e le carte ricaricabili <b>PAYPAL</b>.</p>
                    <p>In nessun momento della procedura di acquisto siamo in grado di conoscere le informazioni relative alla carta di credito dell'acquirente o a altre modalità scelte all'interno del wallet di PayPal.</p>
                </section>
                <section class="f19-privacy-section f19-info-section" id="f19-info-4">
                    <h2>Paypal</h2>
                    <p>Paypal è un altro metodo di pagamento online assolutamente sicuro che ti permetterà di effettuare il pagamento dell’ordine accedendo direttamente al tuo account. I dati relativi al tuo conto e alla tua carta di credito saranno gestiti direttamente da Paypal, che ci fornirà semplicemente una comunicazione via mail dopo che sarà stato effettuato il pagamento.</p>
                    <p>Al momento della conferma d’ordine, ti basterà selezionare l’opzione di pagamento "Carta di credito o Paypal", per essere direttamente trasferito sul sito di PAYPAL, inserisci quindi l'email e la password per accedere al tuo conto Paypal e completare il pagamento.</p>
                </section>
            </div>
        </article>
    </div>
</main>
@endsection
