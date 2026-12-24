@if(\App\Services\F19Assistant\Access::allows(auth()->user()) && \Illuminate\Support\Facades\Route::has('f19.assistant.status'))
<link rel="stylesheet" href="{{ asset('css/f19-assistant.css') }}?v=2">
<div class="f19-ai" id="f19-ai" hidden data-status="{{ route('f19.assistant.status',[],false) }}" data-message="{{ route('f19.assistant.message',[],false) }}" data-csrf="{{ csrf_token() }}">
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
        <div class="f19-ai-chat" id="f19-ai-chat" role="log" aria-live="polite" aria-label="Conversazione"></div>
        <div class="f19-ai-compose">
            <div class="f19-ai-privacy">Assistente AI, non fornisce consigli medici. Non inserire dati personali o sanitari. Le richieste libere possono essere elaborate da Google Gemini. <a href="{{ url('/privacy-policy') }}" target="_blank" rel="noopener">Privacy</a></div>
            <div class="f19-ai-input-row"><textarea id="f19-ai-input" maxlength="350" rows="2" placeholder="Scrivi un messaggio…" aria-label="Messaggio"></textarea><button type="button" id="f19-ai-send" class="f19-ai-send" aria-label="Invia messaggio"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true"><path d="m22 2-7 20-4-9-9-4 20-7ZM22 2 11 13"/></svg></button></div>
        </div>
    </section>
</div>
<script src="{{ asset('js/f19-assistant.js') }}?v=1" defer></script>
@endif
