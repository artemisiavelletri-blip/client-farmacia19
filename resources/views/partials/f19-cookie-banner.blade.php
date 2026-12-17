<section id="f19-cookie-banner" class="f19-cookie" aria-labelledby="f19-cookie-title" hidden>
    <div class="f19-cookie-top">
        <span class="f19-cookie-icon" aria-hidden="true"><i class="far fa-shield-check"></i></span>
        <div><h2 id="f19-cookie-title">Le tue preferenze cookie</h2></div>
        <button type="button" class="f19-cookie-close" data-f19-cookie-action="reject" aria-label="Chiudi e mantieni solo i cookie necessari">×</button>
    </div>
    @if(config('f19-cookies.analytics_enabled', false))
        <p>Utilizziamo cookie necessari al funzionamento del sito e, solo con il tuo consenso, strumenti per misurare le visite. Puoi navigare e acquistare senza accettare quelli facoltativi.</p>
    @else
        <p>Utilizziamo cookie necessari per la sicurezza, l'accesso e il carrello. Al momento gli strumenti di tracciamento facoltativi non sono attivi.</p>
    @endif
    <p>Se rifiuti, restano attivi soltanto i cookie necessari.</p>
    <a class="f19-cookie-policy" href="{{ url('/privacy-policy#cookie-policy') }}">Leggi la Cookie Policy</a>
    <div class="f19-cookie-actions" id="f19-cookie-actions">
        <button class="f19-cookie-button" type="button" data-f19-cookie-action="reject">Rifiuta tutti</button>
        @if(config('f19-cookies.analytics_enabled', false))
            <button class="f19-cookie-button" type="button" data-f19-cookie-action="accept">Accetta tutti</button>
        @endif
    </div>
    <button class="f19-cookie-link" type="button" data-f19-cookie-action="customize" aria-expanded="false" aria-controls="f19-cookie-options">Personalizza preferenze</button>
    <div id="f19-cookie-options" class="f19-cookie-options" hidden>
        <div class="f19-cookie-option">
            <div><strong>Necessari</strong><small>Accesso, carrello, sicurezza e memorizzazione delle scelte.</small></div>
            <span class="f19-cookie-badge">Sempre attivi</span>
        </div>
        <label class="f19-cookie-option" for="f19-cookie-analytics">
            <div><strong>Statistiche</strong><small>Misurazione facoltativa delle visite. @unless(config('f19-cookies.analytics_enabled', false)) Non attive. @endunless</small></div>
            <input id="f19-cookie-analytics" type="checkbox" @unless(config('f19-cookies.analytics_enabled', false)) disabled @endunless>
        </label>
        <div class="f19-cookie-option"><div><strong>Marketing</strong><small>Profilazione e pubblicità personalizzata.</small></div><span class="f19-cookie-badge">Non attivo</span></div>
        <button class="f19-cookie-button f19-cookie-save" type="button" data-f19-cookie-action="save">Salva preferenze</button>
    </div>
    <p id="f19-cookie-status" role="status" hidden></p>
</section>
<noscript><p class="f19-cookie-noscript">I tracciamenti facoltativi non sono attivi senza JavaScript. <a href="{{ url('/privacy-policy#cookie-policy') }}">Cookie Policy</a>.</p></noscript>
