<section id="f19-cookie-banner" class="f19-cookie" hidden>
    <div class="f19-cookie-dialog" role="dialog" aria-modal="true" aria-labelledby="f19-cookie-title" aria-describedby="f19-cookie-description" tabindex="-1">
    <div class="f19-cookie-top">
        <span class="f19-cookie-icon" aria-hidden="true"><i class="far fa-shield-check"></i></span>
        <div><h2 id="f19-cookie-title">Le tue preferenze cookie</h2></div>
    </div>
    @if(config('f19-cookies.analytics_enabled', false))
        <p id="f19-cookie-description">Utilizziamo cookie necessari al funzionamento del sito e, solo con il tuo consenso, strumenti per misurare le visite. Puoi navigare e acquistare senza accettare quelli facoltativi.</p>
    @else
        <p id="f19-cookie-description">Utilizziamo cookie necessari per la sicurezza, l'accesso e il carrello. Al momento gli strumenti di tracciamento facoltativi non sono attivi.</p>
    @endif
    <p>Puoi scegliere di mantenere attivi soltanto i cookie necessari.</p>
    <div class="f19-cookie-policy-links">
        <a class="f19-cookie-policy" data-f19-cookie-policy-link href="{{ url('/privacy-policy') }}">Privacy Policy</a>
        <a class="f19-cookie-policy" data-f19-cookie-policy-link href="{{ url('/privacy-policy') }}#cookie-policy">Cookie Policy</a>
    </div>
    <div class="f19-cookie-actions" id="f19-cookie-actions">
        <button class="f19-cookie-button" type="button" data-f19-cookie-action="accept">Accetta tutti</button>
        <button class="f19-cookie-button" type="button" data-f19-cookie-action="reject">Accetta solo necessari</button>
    </div>
    <button class="f19-cookie-link" type="button" data-f19-cookie-action="customize" aria-expanded="false" aria-controls="f19-cookie-options">Personalizza preferenze</button>
    <div id="f19-cookie-options" class="f19-cookie-options" hidden>
        <div class="f19-cookie-option">
            <div><strong>Necessari</strong><small>Accesso, carrello, sicurezza e memorizzazione delle scelte.</small></div>
            <span class="f19-cookie-badge">Sempre attivi</span>
        </div>
        <label class="f19-cookie-option" for="f19-cookie-analytics">
            <span><strong>Statistiche</strong><small>Misurazione facoltativa delle visite. @unless(config('f19-cookies.analytics_enabled', false)) Non disponibili al momento. @endunless</small></span>
            <input id="f19-cookie-analytics" type="checkbox" @unless(config('f19-cookies.analytics_enabled', false)) disabled @endunless>
        </label>
        <div class="f19-cookie-option"><div><strong>Marketing</strong><small>Profilazione e pubblicità personalizzata.</small></div><span class="f19-cookie-badge">Non attivo</span></div>
        <button class="f19-cookie-button f19-cookie-save" type="button" data-f19-cookie-action="save">Salva preferenze</button>
    </div>
    <p id="f19-cookie-status" role="status" hidden></p>
    </div>
</section>
<noscript><p class="f19-cookie-noscript">I tracciamenti facoltativi non sono attivi senza JavaScript. <a href="{{ url('/privacy-policy#cookie-policy') }}">Cookie Policy</a>.</p></noscript>
