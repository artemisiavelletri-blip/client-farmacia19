@extends('master')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/f19-privacy.css') }}?v=2">
@endsection

@section('content')
<main class="main f19-privacy-page f19-info-page">
    <div class="container f19-privacy-shell">
        <header class="f19-privacy-hero">
            <div class="f19-privacy-hero-icon" aria-hidden="true"><i class="far fa-box-open"></i></div>
            <div>
                <h1>Politica di reso</h1>
                <p>Restituzione della merce e diritto di recesso.</p>
            </div>
        </header>
        <nav class="f19-privacy-nav f19-info-nav" aria-label="Indice della pagina">
            <a href="#f19-info-1">Diritto di recesso</a>
            <a href="#f19-info-2">Restituzione della merce</a>
            <a href="#f19-info-3">Rimborso</a>
        </nav>
        <article class="f19-privacy-card">
            <div class="f19-privacy-content">
                <section class="f19-privacy-section f19-info-section" id="f19-info-1">
                    <h2>Diritto di recesso</h2>
                    <p>Qualora il Cliente sia un "consumatore" (ossia una persona fisica che agisce per scopi estranei all'attività imprenditoriale, commerciale, artigianale o professionale eventualmente svolta), ha diritto, ai sensi e per gli effetti del D. Lgs. 206/2005  aggiornato dal Codice del Consumo in attuazione della direttiva 2011/83/UE sui diritti dei consumatori in vigore dal 14 giugno 2014, di recedere dai Contratti di Compravendita entro 14 giorni dalla data di ricevimento dei Prodotti oggetto dei Contratti di Compravendita. Il Diritto di recesso deve essere esercitato dal Cliente inviando a Farmacia19 una comunicazione scritta, a mezzo e-mail all'indirizzo indicato nella pagina dei Contatti, contenente:</p>
                    <ul class="f19-info-list">
                        <li>la manifestazione di volontà di avvalersi del diritto di recesso;</li>
                        <li>l’indicazione del numero d'ordine che ha dato luogo al Contratto di Compravendita dal quale intende recedere.</li>
                    </ul>
                </section>
                <section class="f19-privacy-section f19-info-section" id="f19-info-2">
                    <h2>Restituzione della merce</h2>
                    <p>In caso di esercizio da parte del Cliente del diritto di recesso:</p>
                    <ul class="f19-info-list">
                        <li>il Cliente deve restituire i Prodotti entro 14 giorni dalla data della comunicazione di recesso;</li>
                        <li>tutti i costi connessi alla restituzione dei Prodotti sono interamente a carico dei Clienti;</li>
                    </ul>
                </section>
                <section class="f19-privacy-section f19-info-section" id="f19-info-3">
                    <h2>Rimborso</h2>
                    <ul class="f19-info-list">
                        <li>Farmacia19 si impegna a rimborsare il Prezzo nel minor tempo possibile, e comunque entro 14 giorni dalla data di ricevimento della comunicazione di recesso a condizione che:</li>
                        <li>i prodotti siano stati restituiti e siano integri;</li>
                        <li>sia restituito anche l’imballaggio/confezione originale dei prodotti e lo stesso sia integro;</li>
                        <li>siano restituiti anche eventuali accessori e gli stessi siano integri;</li>
                        <li>i prodotti non siano stati utilizzati in maniera diversa da quella necessaria per stabilirne la natura, le caratteristiche e il funzionamento;</li>
                        <li>Farmacia19 comunicherà al Cliente le modalità di rimborso del prezzo e potrà, a tal fine, richiedere al Cliente i suoi dati bancari (IBAN e intestatario del c/c).</li>
                    </ul>
                    <p>Nel caso in cui il prodotto sia deteriorato o danneggiato Farmacia19 rimborserà comunque il prodotto, ma al prezzo diminuito del deprezzamento causato dal cliente.</p>
                </section>
            </div>
        </article>
    </div>
</main>
@endsection
