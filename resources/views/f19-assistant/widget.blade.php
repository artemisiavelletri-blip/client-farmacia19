@if(\App\Services\F19Assistant\Access::allows(auth()->user()) && \Illuminate\Support\Facades\Route::has('f19.assistant.status') && \Illuminate\Support\Facades\Route::has('f19.assistant.begin') && \Illuminate\Support\Facades\Route::has('f19.assistant.end'))
<link rel="stylesheet" href="{{ asset('css/f19-assistant.css') }}?v=4">
<link rel="stylesheet" href="{{ asset('css/f19-assistant-stock.css') }}?v=1">
<div class="f19-ai" id="f19-ai" hidden data-status="{{ route('f19.assistant.status',[],false) }}" data-message="{{ route('f19.assistant.message',[],false) }}" data-begin="{{ route('f19.assistant.begin',[],false) }}" data-end="{{ route('f19.assistant.end',[],false) }}" data-csrf="{{ csrf_token() }}">
    <button class="f19-ai-launch" id="f19-ai-launch" type="button" aria-controls="f19-ai-panel" aria-expanded="false" aria-label="Apri Assistente Farmacia19">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 11.5a8.5 8.5 0 0 1-8.5 8.5 9 9 0 0 1-4-.9L3 20l1-4.3A8.5 8.5 0 1 1 20 11.5Z"/><path d="M8 11.5h.01M12 11.5h.01M16 11.5h.01" stroke-width="2.7"/></svg><span>Assistente</span>
    </button>
    <section class="f19-ai-panel" id="f19-ai-panel" hidden role="region" aria-label="Assistente Farmacia19">
        <header class="f19-ai-header">
            <div class="f19-ai-avatar"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v3M5 8h14a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2zM8 13h.01M16 13h.01M9 17h6"/></svg></div>
            <div class="f19-ai-header-text"><strong>Assistente Farmacia19</strong><small>Informazioni e ricerca prodotti</small></div>
            <button type="button" class="f19-ai-icon" id="f19-ai-reset" aria-label="Nuova conversazione" title="Nuova conversazione"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 10a8 8 0 1 1 1 7M4 4v6h6"/></svg></button>
            <button type="button" class="f19-ai-icon" id="f19-ai-close" aria-label="Chiudi assistente"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button>
        </header>
        <div class="f19-ai-notice" id="f19-ai-notice" hidden>
            <div class="f19-ai-notice-card">
                <div class="f19-ai-notice-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22S4 18 4 11V5l8-3 8 3v6c0 7-8 11-8 11Z"/><path d="m9 12 2 2 4-4"/></svg></div>
                <h2>Prima di iniziare</h2>
                <p>Stai interagendo con un assistente virtuale. Per comprendere alcune richieste utilizziamo Google Gemini.</p>
                <div class="f19-ai-notice-warning">Non inserire dati personali, informazioni sanitarie o prescrizioni mediche. L'assistente non sostituisce il medico o il farmacista.</div>
                <a class="f19-ai-notice-policy" href="{{ url('/privacy-policy') }}#assistente-ai" target="_blank" rel="noopener noreferrer">Informativa privacy dell’assistente AI</a>
                <button type="button" class="f19-ai-start" id="f19-ai-start">Inizia conversazione</button>
                <p class="f19-ai-notice-error" id="f19-ai-notice-error" role="status" hidden></p>
                <small class="f19-ai-notice-foot">L'utilizzo è facoltativo. Puoi continuare a navigare e acquistare senza usare il chatbot.</small>
            </div>
        </div>
        <div class="f19-ai-chat" id="f19-ai-chat" hidden role="log" aria-live="polite" aria-label="Conversazione"></div>
        <div class="f19-ai-compose" id="f19-ai-compose" hidden>
            <div class="f19-ai-privacy">Assistente AI, non fornisce consigli medici. Non inserire dati personali o sanitari. Le richieste libere possono essere elaborate da Google Gemini. <a href="{{ url('/privacy-policy') }}#assistente-ai" target="_blank" rel="noopener noreferrer">Privacy</a> · <button type="button" id="f19-ai-end" class="f19-ai-end">Termina utilizzo</button></div>
            <div class="f19-ai-input-row"><textarea id="f19-ai-input" maxlength="350" rows="2" placeholder="Scrivi un messaggio…" aria-label="Messaggio"></textarea><button type="button" id="f19-ai-send" class="f19-ai-send" aria-label="Invia messaggio"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true"><path d="m22 2-7 20-4-9-9-4 20-7ZM22 2 11 13"/></svg></button></div>
        </div>
    </section>
</div>
<script src="{{ asset('js/f19-assistant.js') }}?v=7" defer></script>
@else
{{-- Clear any tab-only chat state when the existing pilot authentication is absent. --}}
<script>try{sessionStorage.removeItem('f19_assistant_tab_v1')}catch(e){}</script>
@endif
