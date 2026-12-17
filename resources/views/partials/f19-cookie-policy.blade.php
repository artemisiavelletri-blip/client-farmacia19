<section id="cookie-policy" style="scroll-margin-top:100px;margin-top:38px">
    <h2>Cookie Policy</h2>
    <p>Informazioni sull'utilizzo di cookie e altri strumenti di memorizzazione sul sito Farmacia19, ai sensi dell'art. 122 del D.Lgs. 196/2003 e del Regolamento (UE) 2016/679.</p>
    <h3 class="mt-4">Cookie necessari</h3>
    <p>Sono utilizzati per erogare le funzioni richieste, mantenere la sessione, garantire la sicurezza dei moduli, accedere all'account, gestire il carrello e completare gli acquisti. Non richiedono un consenso facoltativo.</p>
    <div class="table-responsive">
      <table class="table table-bordered">
        <thead><tr><th>Nome / strumento</th><th>Finalità</th><th>Durata</th></tr></thead>
        <tbody>
          <tr><td>{{ config('session.cookie', 'laravel_session') }}</td><td>Sessione e sicurezza</td><td>{{ config('session.expire_on_close') ? 'Fino alla chiusura del browser' : config('session.lifetime', 120).' minuti (rinnovabili durante l’uso)' }}</td></tr>
          <tr><td>XSRF-TOKEN (se presente)</td><td>Protezione delle richieste</td><td>Durata legata alla sessione</td></tr>
          <tr><td>f19_cookie_preferences_v1 (memoria locale)</td><td>Ricorda la scelta sui cookie e la relativa versione</td><td>{{ config('f19-cookies.days',185) }} giorni di validità; la scelta può essere modificata prima della scadenza</td></tr>
        </tbody>
      </table>
    </div>
    <h3 class="mt-4">Statistiche e marketing</h3>
    <p>Le visualizzazioni dei prodotti sono conteggiate in forma aggregata, senza creare un nuovo storico di consultazione per utente o sessione.</p>
    @if(config('f19-cookies.analytics_enabled', false))
      <p>Se acconsenti alle statistiche facoltative, Google Tag Manager può caricare gli strumenti statistici autorizzati sulla pagina iniziale, in condizioni limitate. Il marketing e la personalizzazione pubblicitaria sono disabilitati. Consulta anche <a href="https://policies.google.com/privacy?hl=it" rel="noopener noreferrer" target="_blank">l'informativa di Google</a>.</p>
    @else
      <p>Gli strumenti statistici di terze parti e quelli di profilazione pubblicitaria non sono attivi attraverso il sistema di gestione del consenso.</p>
    @endif
    <h3 class="mt-4">Servizi richiesti dall’utente</h3>
    <p>Le funzioni di pagamento, autenticazione con fornitori esterni e protezione antispam possono avvalersi di servizi terzi nelle relative pagine. Il loro trattamento è distinto dalle preferenze per statistiche e marketing. Per conoscere i trattamenti propri dei fornitori consulta le relative informative.</p>
    <h3 class="mt-4">Modifica delle preferenze</h3>
    <p>Puoi rifiutare i cookie facoltativi, accettare quelli disponibili oppure modificare o revocare la scelta in qualsiasi momento, senza perdere le funzionalità essenziali del negozio. Le scelte sono memorizzate sul dispositivo; le ricevute tecniche delle scelte registrate dal server sono conservate per {{ config('f19-cookies.receipt_days',365) }} giorni, senza registrare i dati dei prodotti, l'indirizzo IP o l'identificativo dell'account nella ricevuta.</p>
    <p>Puoi inoltre cancellare i cookie e i dati locali dalle impostazioni del browser. Per richieste riguardanti il trattamento dei dati: <a href="mailto:info@farmacia19.it">info@farmacia19.it</a>.</p>
    <button type="button" class="theme-btn" data-f19-cookie-open>Gestisci preferenze cookie</button>
</section>
