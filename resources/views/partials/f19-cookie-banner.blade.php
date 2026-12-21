@php
    $f19PersonalEnabled = (bool) config('f19-analytics.personal_enabled', false);
    $f19PersonalGuest = !auth()->check();
    $f19PersonalCustomer = auth()->check() && auth()->user()->role === 'user' && !auth()->user()->deleted_at;
@endphp
<section id="f19-cookie-banner" class="f19-cookie" hidden>
    <div class="f19-cookie-dialog" role="dialog" aria-modal="true" aria-labelledby="f19-cookie-title" aria-describedby="f19-cookie-description" tabindex="-1">
    <div class="f19-cookie-top">
        <span class="f19-cookie-icon" aria-hidden="true"><i class="far fa-shield-check"></i></span>
        <div><h2 id="f19-cookie-title">Le tue preferenze cookie</h2></div>
    </div>
    <p id="f19-cookie-description">
        Utilizziamo cookie necessari per la sicurezza, l’accesso e il carrello.
        @if(config('f19-analytics.enabled', false))
            Raccogliamo inoltre statistiche anonime sull’utilizzo del catalogo, senza associarle al tuo account.
        @endif
    </p>
    <p>Con <strong>Accetta tutti</strong> autorizzi gli strumenti statistici facoltativi disponibili. Con <strong>Accetta solo necessari</strong> disattivi le preferenze facoltative.</p>
    @if($f19PersonalEnabled && $f19PersonalCustomer)
        <p>Con <strong>Accetta tutti</strong> acconsenti espressamente anche alle statistiche personalizzate: Farmacia19 associa al tuo account le future consultazioni dei prodotti e le ricerche riconosciute nel catalogo, inclusi farmaci e termini che possono rivelare informazioni sulla salute, per analizzare l’utilizzo del catalogo. Lo storico è visibile al personale autorizzato per un massimo di 90 giorni. Puoi scegliere separatamente in <strong>Personalizza preferenze</strong> e revocare il consenso senza conseguenze sugli acquisti.</p>
    @elseif($f19PersonalEnabled)
        <p>Le statistiche personalizzate relative al catalogo possono rivelare informazioni sulla salute. Per autorizzarle devi accedere al tuo account e selezionare la relativa preferenza in <strong>Personalizza preferenze</strong>. La scelta è facoltativa e revocabile.</p>
    @endif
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
        <div class="f19-cookie-option">
            <div><strong>Statistiche anonime interne</strong><small>Consultazioni e ricerche aggregate, senza cronologia individuale. I termini non riconosciuti non vengono conservati.</small></div>
            <span class="f19-cookie-badge">{{ config('f19-analytics.enabled', false) ? 'Attive' : 'Non attive' }}</span>
        </div>
        <label class="f19-cookie-option" for="f19-cookie-analytics">
            <span><strong>Statistiche facoltative</strong><small>Misurazione delle visite tramite eventuali strumenti esterni. @unless(config('f19-cookies.analytics_enabled', false)) Non disponibili al momento. @endunless</small></span>
            <input id="f19-cookie-analytics" type="checkbox" @unless(config('f19-cookies.analytics_enabled', false)) disabled @endunless>
        </label>
        @if($f19PersonalEnabled && $f19PersonalCustomer)
        <label class="f19-cookie-option" for="f19-cookie-personal">
            <span><strong>Statistiche personalizzate</strong><small>Acconsento espressamente ad associare al mio account le future consultazioni di prodotti e le ricerche riconosciute nel catalogo, inclusi farmaci e termini che possono rivelare informazioni sulla salute, per l’analisi dell’utilizzo del catalogo da parte di Farmacia19. Lo storico sarà visibile al personale autorizzato per un massimo di 90 giorni; posso revocare il consenso ed eliminarlo in ogni momento senza conseguenze sugli acquisti.</small></span>
            <input id="f19-cookie-personal" type="checkbox" disabled
                data-version="{{ config('f19-analytics.personal_version') }}" data-scope="catalog-health-v1" data-account="{{ (int) auth()->id() }}" data-endpoint="/statistics-personal/preference" aria-describedby="f19-cookie-personal-status">
        </label>
        <p id="f19-cookie-personal-status" role="status" aria-live="polite">Caricamento preferenza account…</p>
        @else
        <div class="f19-cookie-option">
            <div><strong>Statistiche personalizzate</strong><small>
                @if(!$f19PersonalEnabled)
                    Il servizio non è attualmente abilitato.
                @else
                    Accedi al tuo account per scegliere se autorizzare la raccolta individuale delle attività del catalogo.
                @endif
            </small></div>
            <span class="f19-cookie-badge">{{ $f19PersonalEnabled ? 'Accedi' : 'Non disponibili' }}</span>
        </div>
        @endif
        <button class="f19-cookie-button f19-cookie-save" type="button" data-f19-cookie-action="save">Salva preferenze</button>
    </div>
    <p id="f19-cookie-status" role="status" hidden></p>
    <button class="f19-cookie-link" type="button" data-f19-cookie-action="continue-necessary" id="f19-cookie-continue-necessary" hidden>Continua senza cookie facoltativi</button>
    </div>
</section>
<noscript><p class="f19-cookie-noscript">I tracciamenti facoltativi non sono attivi senza JavaScript. <a href="{{ url('/privacy-policy#cookie-policy') }}">Cookie Policy</a>.</p></noscript>
