<section id="f19-cookie-banner" class="f19-cookie" hidden>
    <div class="f19-cookie-dialog" role="dialog" aria-modal="true" aria-labelledby="f19-cookie-title" aria-describedby="f19-cookie-description" tabindex="-1">
    <div class="f19-cookie-top">
        <span class="f19-cookie-icon" aria-hidden="true"><i class="far fa-shield-check"></i></span>
        <div><h2 id="f19-cookie-title">Le tue preferenze cookie</h2></div>
    </div>
    <p id="f19-cookie-description">Utilizziamo cookie necessari per la sicurezza, l’accesso e il carrello. @if(config('f19-analytics.enabled', false))Misuriamo inoltre l’utilizzo del catalogo tramite statistiche interne aggregate, senza collegarle all’account. @endif Puoi navigare e acquistare senza accettare gli strumenti facoltativi.</p>
    @if(config('f19-analytics.personal_enabled', false) && auth()->check() && auth()->user()->role === 'user' && !auth()->user()->deleted_at)
    <p>Le scelte sui cookie non modificano le statistiche del tuo account. Per autorizzarle o revocarle, apri Personalizza preferenze e salva la tua scelta.</p>
    @else
    <p>Le eventuali statistiche personalizzate hanno una preferenza separata, gestibile dopo l’accesso all’account.</p>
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
        @if(config('f19-analytics.personal_enabled', false) && auth()->check() && auth()->user()->role === 'user' && !auth()->user()->deleted_at)
        <label class="f19-cookie-option" for="f19-cookie-personal">
            <span><strong>Statistiche personalizzate</strong><small>Consenti di associare al tuo account alcune ricerche e consultazioni di prodotti non sensibili per migliorare il catalogo. Lo storico è conservato per un massimo di 90 giorni; puoi revocare il consenso ed eliminarlo in qualsiasi momento. La scelta vale sul sito e sull’app.</small></span>
            <input id="f19-cookie-personal" type="checkbox" disabled
                data-account="{{ (int) auth()->id() }}" data-endpoint="/statistics-personal/preference" aria-describedby="f19-cookie-personal-status">
        </label>
        <p id="f19-cookie-personal-status" role="status" aria-live="polite">Caricamento preferenza account…</p>
        <p><a class="f19-cookie-policy" href="{{ url('/settings/statistics-privacy') }}">Privacy e statistiche dell’account</a></p>
        @endif
        <div class="f19-cookie-option"><div><strong>Marketing</strong><small>Profilazione e pubblicità personalizzata.</small></div><span class="f19-cookie-badge">Non attivo</span></div>
        <button class="f19-cookie-button f19-cookie-save" type="button" data-f19-cookie-action="save">Salva preferenze</button>
    </div>
    <p id="f19-cookie-status" role="status" hidden></p>
    </div>
</section>
<noscript><p class="f19-cookie-noscript">I tracciamenti facoltativi non sono attivi senza JavaScript. <a href="{{ url('/privacy-policy#cookie-policy') }}">Cookie Policy</a>.</p></noscript>
