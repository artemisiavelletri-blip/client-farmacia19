<section class="f19-checkout-review" role="status" aria-labelledby="f19-review-title">
    <h2 id="f19-review-title"><i class="fas fa-info-circle" aria-hidden="true"></i> Verifica del pagamento</h2>
    @if($attempt->verified_at)
        <p>Il pagamento è stato confermato. Stiamo completando la registrazione dell'ordine: non effettuare un nuovo pagamento.</p>
    @else
        <p>Non abbiamo ancora ricevuto un esito definitivo dal gestore. @if(!empty($attempt->credit_deferred)) Il credito non è stato scalato. @endif Verifica prima di riprovare.</p>
    @endif
    @if(session('error'))
        <p>{{ session('error') }}</p>
    @endif
    <p @if($showCheckout) class="visually-hidden" @endif><strong>Importo del pagamento:</strong> {{ \App\Services\F19OrderBalance::money((int)$attempt->due_cents) }}</p>
    <div class="f19-checkout-review-actions">
        <form method="post" action="{{ route('f19.credit.verify',$attempt->request_id) }}">@csrf
            <button type="submit" class="theme-btn">Verifica pagamento</button>
        </form>
        @if(!$attempt->verified_at && !$attempt->capture_started_at)
        <form id="f19-review-cancel" method="post" action="{{ route('f19.credit.cancel',$attempt->request_id) }}">@csrf
            <button type="submit" class="btn btn-outline-secondary">Annulla pagamento</button>
        </form>
        @endif
    </div>
</section>
