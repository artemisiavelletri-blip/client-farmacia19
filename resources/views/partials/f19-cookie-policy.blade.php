<article class="f19-privacy-card" id="cookie-policy" aria-labelledby="f19-cookie-policy-title">
    <header class="f19-privacy-card-head">
        <h2 id="f19-cookie-policy-title">Cookie Policy</h2>
        <p>Informazioni sui cookie e gestione delle preferenze.</p>
    </header>
    <div class="f19-privacy-content">
    <p>Informazioni sull'utilizzo di cookie e altri strumenti di memorizzazione sul sito Farmacia19, ai sensi dell'art. 122 del D.Lgs. 196/2003 e del Regolamento (UE) 2016/679.</p>
    <section class="f19-privacy-section">
    <h3>Cookie necessari</h3>
    <p>Sono utilizzati per erogare le funzioni richieste, mantenere la sessione, garantire la sicurezza dei moduli, accedere all'account, gestire il carrello e completare gli acquisti. Non richiedono un consenso facoltativo.</p>
    <div class="f19-privacy-table-wrap">
      <table class="f19-privacy-table" role="table" aria-label="Cookie necessari">
        <thead><tr role="row"><th scope="col" role="columnheader">Nome / strumento</th><th scope="col" role="columnheader">Finalità</th><th scope="col" role="columnheader">Durata</th></tr></thead>
        <tbody>
          <tr role="row"><td role="cell" data-label="Nome / strumento">{{ config('session.cookie', 'laravel_session') }}</td><td role="cell" data-label="Finalità">Sessione e sicurezza</td><td role="cell" data-label="Durata">{{ config('session.expire_on_close') ? 'Fino alla chiusura del browser' : config('session.lifetime', 120).' minuti (rinnovabili durante l’uso)' }}</td></tr>
          <tr role="row"><td role="cell" data-label="Nome / strumento">XSRF-TOKEN (se presente)</td><td role="cell" data-label="Finalità">Protezione delle richieste</td><td role="cell" data-label="Durata">Durata legata alla sessione</td></tr>
          <tr role="row"><td role="cell" data-label="Nome / strumento">f19_cookie_preferences_v1 (memoria locale)</td><td role="cell" data-label="Finalità">Ricorda la scelta sui cookie e la relativa versione</td><td role="cell" data-label="Durata">{{ config('f19-cookies.days',185) }} giorni di validità; la scelta può essere modificata prima della scadenza</td></tr>
        </tbody>
      </table>
    </div>
    </section>
    <section class="f19-privacy-section">
    <h3>Statistiche e marketing</h3>
    <h4>Statistiche anonime interne</h4>
    @if(config('f19-analytics.enabled', false))
      <p>Farmacia19 elabora internamente contatori aggregati per giorno, canale e prodotto, anche quando il visitatore non ha effettuato l’accesso o ha rifiutato i cookie facoltativi. Le statistiche misurano le consultazioni del catalogo, le ricerche e le aggiunte al carrello, senza associare i contatori a un account, una sessione o un identificativo del dispositivo.</p>
      <p>Per comprendere le ricerche vengono conservati in forma aggregata soltanto termini normalizzati riconosciuti nel catalogo pubblico oppure grafie strettamente simili. Le ricerche non riconosciute, i testi liberi non verificati e le sequenze numeriche estranee ai termini ammessi non sono conservati come testo: contribuiscono soltanto ai contatori generali. Gli eventuali log tecnici e di sicurezza sono separati dalle statistiche.</p>
    @else
      <p>La raccolta statistica interna è attualmente disattivata.</p>
    @endif
    <h4>Statistiche personalizzate</h4>
    @if(config('f19-analytics.personal_enabled', false))
      <p>Solo con un consenso specifico, alcune consultazioni e ricerche relative a termini e prodotti non sensibili selezionati possono essere associate all’account per migliorare il catalogo. Non viene conservato il testo libero delle ricerche nello storico individuale. Lo storico è conservato per un massimo di 90 giorni; la preferenza è distinta dai cookie facoltativi e vale per sito e app. Nel banner puoi autorizzare tutte le categorie disponibili con Accetta tutti, escluderle con Accetta solo necessari o scegliere singolarmente con Personalizza preferenze. La revoca elimina lo storico individuale e non incide sugli ordini o sui contatori aggregati.</p>
      <p>Puoi esprimere questa scelta anche prima dell’accesso: viene conservata nella sessione per un massimo di 24 ore e applicata al primo account cliente con cui accedi nella stessa sessione, soltanto se non ha già una scelta registrata. Non viene raccolto alcuno storico individuale prima dell’accesso. Per consultare, modificare o revocare questa scelta, accedi al tuo account e apri <strong>Gestisci preferenze privacy</strong>. Nella finestra delle preferenze trovi la voce Statistiche personalizzate: modifica la selezione e premi Salva preferenze.</p>
    @else
      <p>La raccolta di nuove statistiche individuali è attualmente disattivata.</p>
    @endif
    <h4>Strumenti facoltativi di terze parti</h4>
    @if(config('f19-cookies.analytics_enabled', false))
      <p>Se acconsenti alle statistiche facoltative, Google Tag Manager può caricare gli strumenti statistici autorizzati sulla pagina iniziale, in condizioni limitate. Il marketing e la personalizzazione pubblicitaria sono disabilitati. Consulta anche <a href="https://policies.google.com/privacy?hl=it" rel="noopener noreferrer" target="_blank">l'informativa di Google</a>.</p>
    @else
      <p>Gli strumenti statistici di terze parti e quelli di profilazione pubblicitaria non sono attivi attraverso il sistema di gestione del consenso.</p>
    @endif
    </section>
    <section class="f19-privacy-section">
    <h3>Servizi richiesti dall’utente</h3>
    <p>Le funzioni di pagamento, autenticazione con fornitori esterni e protezione antispam possono avvalersi di servizi terzi nelle relative pagine. Il loro trattamento è distinto dalle preferenze per statistiche e marketing. Per conoscere i trattamenti propri dei fornitori consulta le relative informative.</p>
    </section>
    <section class="f19-privacy-section">
    <h3>Modifica delle preferenze</h3>
    <p>Puoi rifiutare i cookie facoltativi, accettare quelli disponibili oppure modificare o revocare la scelta in qualsiasi momento, senza perdere le funzionalità essenziali del negozio. Le scelte sono memorizzate sul dispositivo; le ricevute tecniche delle scelte registrate dal server sono conservate per {{ config('f19-cookies.receipt_days',365) }} giorni, senza registrare i dati dei prodotti, l'indirizzo IP o l'identificativo dell'account nella ricevuta.</p>
    <p>Puoi inoltre cancellare i cookie e i dati locali dalle impostazioni del browser. Per richieste riguardanti il trattamento dei dati: <a href="mailto:info@farmacia19.it">info@farmacia19.it</a>.</p>
    <button type="button" class="f19-privacy-manage" data-f19-cookie-open>Gestisci preferenze privacy</button>
    </section>
    </div>
</article>
