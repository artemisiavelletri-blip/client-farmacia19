@extends('master')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/f19-privacy.css') }}?v=1">
@endsection

@section('content')
<main class="main f19-privacy-page">
    <div class="container f19-privacy-shell">
        <header class="f19-privacy-hero">
            <div class="f19-privacy-hero-icon" aria-hidden="true"><i class="far fa-shield-check"></i></div>
            <div>
                <h1>Privacy e cookie</h1>
                <p>Informazioni sul trattamento dei dati personali e sulle preferenze di navigazione.</p>
            </div>
        </header>

        <nav class="f19-privacy-nav" aria-label="Informative privacy">
            <a href="#privacy-policy">Privacy Policy</a>
            <a href="#assistente-ai">Assistente AI</a>
            <a href="#cookie-policy">Cookie Policy</a>
        </nav>

        <article class="f19-privacy-card" id="privacy-policy" aria-labelledby="f19-privacy-title">
            <header class="f19-privacy-card-head">
                <h2 id="f19-privacy-title">Privacy Policy</h2>
                <p>Informazioni a tutela della privacy</p>
            </header>
            <div class="f19-privacy-content">
                <p class="f19-privacy-lead">I vostri dati personali sono preziosi, ce ne prendiamo cura con molta attenzione.</p>
                <section class="f19-privacy-section">
                    <h3>Trattamento dei dati personali</h3>
                    <p>Farmacia19, ai sensi del DL n. 196 del 30 giugno 2003 recante disposizioni a "Tutela delle persone e di altri soggetti rispetto al trattamento dei dati personali", La informa di quanto segue:</p>
                    <p>I dati da Lei forniti (in prosieguo i "Dati") nelle apposite rubriche del Sito, potranno formare oggetto di raccolta, registrazione, organizzazione, conservazione, elaborazione, modificazione, selezione, estrazione, raffronto, utilizzo, interconnessione, blocco, comunicazione, diffusione, cancellazione e distruzione ("il Trattamento"), nel rispetto della Legge e degli obblighi di riservatezza. </p>
                </section>
                <section class="f19-privacy-section">
                    <h3>Finalità del trattamento</h3>
                    <p>I Dati saranno trattati per le finalità di seguito indicate, anche connesse e strumentali all'attività di Farmacia19, in particolare: attività contabili, fiscali, commerciali e amministrative.</p>
                    <p>Eventuali attività di marketing, promozionali, invio di materiale pubblicitario ed informativo, attività dirette di vendita o di collocamento di prodotti o servizi saranno svolte solo se esplicitamente indicato nella scheda di registrazione.</p>
                </section>
                <section class="f19-privacy-section" id="gift-card-privacy">
                    <h3>Gift Card digitali</h3>
                    <p>Per gestire l'acquisto e la consegna di una Gift Card, registriamo nome, cognome ed email del mittente e del destinatario, l'importo, il messaggio facoltativo, la data di invio, i riferimenti del pagamento e lo stato di invio e riscatto. Il destinatario può ricevere la comunicazione anche se non ha ancora un account. L'indirizzo fornito per consegnare il regalo non viene usato per inviare promozioni nell'ambito di questa funzione.</p>
                    <p>Il pagamento viene elaborato dal fornitore scelto tramite la pagina di pagamento e il messaggio viene trasmesso dal servizio email. Il codice riscattato viene collegato all'account per accreditare il saldo e mantenere lo storico dei movimenti. Per chiarimenti o richieste relative a questi dati è possibile scrivere a info@farmacia19.it.</p>
                </section>
                <section class="f19-privacy-section">
                    <h3>Modalità del trattamento</h3>
                    <p>In relazione alle indicate finalità, il Trattamento dei Dati avverrà attraverso strumenti informatici e/o telematici, ovvero su supporto cartaceo, e comunque mediante strumenti idonei a garantirne la sicurezza e la riservatezza.</p>
                </section>
                <section class="f19-privacy-section">
                    <h3>Titolare e destinatari dei dati</h3>
                    <p>Società titolare del trattamento dei dati è la stessa Farmacia19.</p>
                    <p>I Dati potranno essere comunicati, per le finalità di Trattamento sopra elencate, a persone fisiche o giuridiche, enti o consorzi, nominati da Farmacia19 per fornire servizi elaborativi, strumentali o di supporto a quelli di Farmacia19, in particolare: società che svolgono servizi informatici, contabili, commerciali, gestionali, assicurativi, bancari e finanziari, periti, consulenti, legali, organismi associativi, amministrazioni pubbliche, università e centri di ricerca.</p>
                    <p>Potranno altresì essere comunicati a società controllate e/o collegate, anche indirettamente, a Farmacia19. Un elenco dettagliato dei soggetti ai quali i dati possono essere comunicati è disponibile presso gli uffici di Farmacia19. I Dati potranno essere trasferiti all'estero.</p>
                </section>
                <section class="f19-privacy-section">
                    <h3>Diritti degli interessati</h3>
                    <p>Farmacia19 la informa altresì che, in relazione al predetto Trattamento, lei potrà esercitare i diritti previsti dalla legge, tra cui, in particolare, il diritto di conoscere i Suoi dati personali registrati, ottenerne l'aggiornamento, la rettifica o l'integrazione, opporsi a trattamenti di dati illegittimi o effettuati per fini di informazione commerciale, invio di materiale pubblicitario, vendite dirette, comunicazione commerciale interattiva.</p>
                    <p>Parte di queste modifiche potranno essere effettuate attraverso questa stessa scheda di registrazione on line. Per modifiche non consentite on line potrà rivolgersi a Farmacia19.</p>
                </section>
            </div>
        </article>

        @include('partials.f19-assistant-privacy')

        @include('partials.f19-cookie-policy')
    </div>
</main>
@endsection
