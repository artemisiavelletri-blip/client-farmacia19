@extends('master')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/f19-privacy.css') }}?v=2">
@endsection

@section('content')
<main class="main f19-privacy-page f19-info-page">
    <div class="container f19-privacy-shell">
        <header class="f19-privacy-hero">
            <div class="f19-privacy-hero-icon" aria-hidden="true"><i class="far fa-truck"></i></div>
            <div>
                <h1>Modalità e costi di spedizione</h1>
                <p>Corriere, tempi e costi di spedizione.</p>
            </div>
        </header>
        <nav class="f19-privacy-nav f19-info-nav" aria-label="Indice della pagina">
            <a href="#f19-info-1">Modalità di spedizione</a>
            <a href="#f19-info-2">Tempi di consegna</a>
            <a href="#f19-info-3">Costi di spedizione</a>
        </nav>
        <article class="f19-privacy-card">
            <div class="f19-privacy-content">
                <p class="f19-privacy-lead"><i>Corriere, tempi e costi di spedizione</i></p>
                <section class="f19-privacy-section f19-info-section" id="f19-info-1">
                    <h2>Modalità di spedizione</h2>
                    <p>Farmacia19 spedisce a mezzo Corriere espresso <b>SDA</b>.</p>
                </section>
                <section class="f19-privacy-section f19-info-section" id="f19-info-2">
                    <h2>Tempi di consegna</h2>
                    <p>I <b>Tempi di Consegna</b> previsti per i nostri prodotti sono compresi tra <b>1 e 2 giorni lavorativi</b>.</p>
                    <p>I prodotti segnati sul sito con la dicitura <b>1 giorno</b> sono prodotti che non abbiamo a magazzino, pertanto dobbiamo ordinarli al fornitore e verranno spediti il <b>giorno immediatamente successivo</b> a quello dell'effettuato ordine.</p>
                    <p>Alcuni prodotti, invece, sono segnati con la dicitura <b>15 giorni</b>.</p>
                    <p>Questo vuol dire che verranno consegnati entro <b>quindici giorni lavorativi a partire dalla data dell'effettuato ordine</b>.</p>
                    <p>Il corriere ritira le spedizioni entro le <b>15.00</b>, pertanto tutti gli ordini che ci pervengono dopo questo orario verrano evasi nel giorno successivo.</p>
                    <h3 class="f19-info-note">!!N.B.!!</h3>
                    <p>I prodotti segnati come a <b>1 giorno</b>, se ordinati <b>dopo le 15.00 e prima dell 18:30</b>, verranno comunque spediti il giorno successivo, senza ulteriori ritardi, in quanto il nostro fornitore ci consegna i prodotti ogni mattino.</p>
                    <p>Per ulteriori informazioni siamo <b>a vostra disposizione allo 3890634591</b> o mezzo mail scrivendo a <b><a href="mailto:info@farmaciartemisia.it">info@farmaciartemisia.it</a></b></p>
                </section>
                <section class="f19-privacy-section f19-info-section" id="f19-info-3">
                    <h2>Costi di spedizione</h2>
                    <p>Farmacia19 applica i seguenti costi di spedizione validi solo per l'Italia:</p>
                    <h3>Corriere espresso</h3>
                    <p>Per importi fino a 49.90 €: 5.9 €<br>
                        Per importi oltre 49.90 €: Gratis</p>
                    <p>Per <b>alcuni prodotti</b> sono in vigore, invece, prezzistiche differenti.</p>
                    <p>Questo a causa del maggiore volume, che comporta un diverso tipo di trasporto, o del peso dei prodotti.</p>
                    <p><b>Anche queste spese di spedizione decadono</b>, in ogni caso, una volta superata la cifra di <b>€ 49.90</b>.</p>
                </section>
            </div>
        </article>
    </div>
</main>
@endsection
