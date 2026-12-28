<section class="f19-checkout-review" role="status" aria-labelledby="f19-review-title">
    <h2 id="f19-review-title"><i class="fas fa-info-circle" aria-hidden="true"></i> Verifica del pagamento</h2>
    <?php if ($attempt->verified_at): ?>
        <p>Il pagamento è stato confermato. Stiamo completando la registrazione dell'ordine: non effettuare un nuovo pagamento.</p>
    <?php else: ?>
        <p>Non abbiamo ancora ricevuto un esito definitivo dal gestore. <?php if (!empty($attempt->credit_deferred)): ?> Il credito non è stato scalato. <?php endif; ?> Verifica prima di riprovare.</p>
    <?php endif; ?>
    <?php if (session('error')): ?>
        <p>{{ session('error') }}</p>
    <?php endif; ?>
    <p <?php if ($showCheckout): ?> class="visually-hidden" <?php endif; ?>><strong>Importo del pagamento:</strong> {{ \App\Services\F19OrderBalance::money((int)$attempt->due_cents) }}</p>
    <div class="f19-checkout-review-actions">
        <form method="post" action="{{ route('f19.credit.verify',$attempt->request_id) }}">@csrf
            <button type="submit" class="theme-btn">Verifica pagamento</button>
        </form>
        <?php if (!$attempt->verified_at && !$attempt->capture_started_at): ?>
        <form id="f19-review-cancel" method="post" action="{{ route('f19.credit.cancel',$attempt->request_id) }}">@csrf
            <button type="submit" class="btn btn-outline-secondary">Annulla pagamento</button>
        </form>
        <?php endif; ?>
    </div>
</section>
