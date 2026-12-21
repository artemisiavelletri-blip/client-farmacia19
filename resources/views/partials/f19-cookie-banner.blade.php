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
    <p>
        Con <strong>Accetta tutti</strong> autorizzi le statistiche facoltative disponibili.
        @if($f19PersonalEnabled && $f19PersonalCustomer)
            Autorizzi anche le statistiche personalizzate: alcune future consultazioni e ricerche di prodotti non sensibili saranno associate al tuo account per migliorare il catalogo, per un massimo di 90 giorni.
        @elseif($f19PersonalEnabled && $f19PersonalGuest)
            Autorizzi anche le statistiche personalizzate per il primo account con cui accederai nella stessa sessione entro 24 ore, se non ha già una preferenza registrata. Riguardano solo consultazioni e ricerche future di prodotti non sensibili, conservate fino a 90 giorni per migliorare il catalogo.
        @endif
    </p>
    <p>
        Con <strong>Accetta solo necessari</strong> disattivi tutte le statistiche facoltative.
        @if($f19PersonalEnabled && $f19PersonalCustomer)
            Se avevi autorizzato le statistiche personalizzate, il consenso viene revocato e lo storico individuale eliminato.
        @endif
        Puoi cambiare la tua scelta in qualsiasi momento.
    </p>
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
            <span><strong>Statistiche personalizzate</strong><small>Consenti di associare al tuo account alcune ricerche e consultazioni di prodotti non sensibili per migliorare il catalogo. Lo storico è conservato per un massimo di 90 giorni; puoi revocare il consenso ed eliminarlo in qualsiasi momento. La scelta vale sul sito e sull’app.</small></span>
            <input id="f19-cookie-personal" type="checkbox" disabled
                data-version="{{ config('f19-analytics.personal_version') }}" data-account="{{ (int) auth()->id() }}" data-claim="{{ \App\Services\F19PersonalStatistics::validGuestChoice(session(\App\Services\F19PersonalStatistics::GUEST_KEY)) ? 1 : 0 }}" data-endpoint="/statistics-personal/preference" aria-describedby="f19-cookie-personal-status">
        </label>
        <p id="f19-cookie-personal-status" role="status" aria-live="polite">Caricamento preferenza account…</p>
        @elseif($f19PersonalEnabled && $f19PersonalGuest)
        <label class="f19-cookie-option" for="f19-cookie-personal">
            <span><strong>Statistiche personalizzate</strong><small>Acconsento ad associare alcune ricerche e consultazioni future di prodotti non sensibili al primo account cliente con cui accederò in questa sessione, entro 24 ore. La scelta sarà applicata automaticamente se l’account non ha già espresso una preferenza. Nessuno storico individuale prima dell’accesso. Conservazione fino a 90 giorni; puoi revocare il consenso ed eliminare lo storico dall’account in qualsiasi momento.</small></span>
            <input id="f19-cookie-personal" type="checkbox" disabled
                data-version="{{ config('f19-analytics.personal_version') }}" data-mode="guest" data-endpoint="/statistics-personal/guest-preference" aria-describedby="f19-cookie-personal-status">
        </label>
        <p id="f19-cookie-personal-status" role="status" aria-live="polite">Caricamento preferenza…</p>
        @else
        <div class="f19-cookie-option">
            <div>
                <strong>Statistiche personalizzate</strong>
                <small>Consultazioni e ricerche di prodotti non sensibili associati all’account soltanto con il tuo consenso.
                    @if(!$f19PersonalEnabled)
                        Il servizio non è attualmente abilitato.
                    @else
                        Accedi con il tuo account cliente per gestire questa preferenza.
                    @endif
                </small>
            </div>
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
