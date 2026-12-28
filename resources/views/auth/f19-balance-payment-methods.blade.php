@php
    $choices=[
        'stripe'=>['Paga con carta','far fa-credit-card',\App\Http\Controllers\F19AmendmentPaymentController::nexiConfigured()],
        'paypal'=>['PayPal','fab fa-paypal',\App\Services\F19BalancePaypal::configured()],
        'bank_transfer'=>['Paga con bonifico','fas fa-building-columns',true],
        'cash_on_delivery'=>['Paga alla consegna','fas fa-truck',true],
    ];
    if($b->kind==='credit_checkout' && \App\Http\Controllers\F19AmendmentPaymentController::nexiConfigured()){
        $choices=['stripe'=>$choices['stripe'],'applepay'=>['Apple Pay','fab fa-apple-pay',true],'googlepay'=>['Google Pay','fab fa-google-pay',true]]+array_diff_key($choices,['stripe'=>true]);
    }
    $cards=auth()->user()->paymentMethods()->whereNotNull('stripe_payment_method_id')->get();
    $existingFee=(int)$b->cod_fee_cents;
@endphp
<style>
#f19-balance-select [hidden]{display:none!important}
.f19-balance-choice {position:relative;margin:0 0 9px}
.f19-balance-choice input[type=radio] {position:absolute;opacity:0;width:1px;height:1px}
.f19-balance-choice label {cursor:pointer;display:flex;align-items:center;gap:12px;padding:14px 12px;border:1px solid #dce7eb;border-radius:10px;color:#07364c;font-weight:650;margin:0;background:#fff;line-height:1.35}
.f19-balance-choice label i:first-child {font-size:21px;color:#214b59;width:28px;text-align:center}
.f19-balance-choice label .f19-balance-tick {margin-left:auto;color:#008d83;opacity:0}
.f19-balance-choice input:checked+label {background:#eaf8f6;border:1px solid #008d83;box-shadow:0 0 0 1px #008d83}
.f19-balance-choice input:checked+label .f19-balance-tick {opacity:1}
.f19-balance-choice input:focus-visible+label {outline:2px solid #005c57;outline-offset:3px}
.f19-balance-choice input:disabled+label {opacity:.55;cursor:not-allowed}
.f19-balance-due {display:flex;justify-content:space-between;align-items:center;gap:10px;border-top:1px solid #dce7eb;padding-top:13px;margin-top:12px;color:#07364c}
.f19-balance-due strong {font-size:22px;color:#008d83;white-space:nowrap}
</style>
<form method="post" action="{{ route('f19.balance.select',$order->id) }}" id="f19-balance-select"
      data-due="{{ (int)$b->due_cents }}" data-total="{{ (int)$b->total_cents }}" data-fee="{{ $existingFee }}">
    @csrf
    <input type="hidden" name="expected_total" value="{{ $b->total_cents }}">
    <h3 class="mt-3 mb-2" style="font-size:16px">Metodo di pagamento</h3>
    @foreach($choices as $key=>$choice)
    <div class="f19-balance-choice" @if($key==='applepay') id="f19-balance-applepay" hidden @endif>
        <input type="radio" name="method" id="f19-method-{{ $key }}" value="{{ $key }}" required @disabled(!$choice[2] || $key==='applepay')>
        <label for="f19-method-{{ $key }}"><i class="{{ $choice[1] }}" aria-hidden="true"></i>
            <span>{{ $choice[0] }}
                @if(!$choice[2])<small class="d-block text-muted">Non disponibile</small>@endif
                @if($key==='cash_on_delivery')<small class="d-block text-muted">{{ $existingFee ? 'Supplemento già incluso' : 'Supplemento di 2,00 €' }}</small>@endif
            </span><i class="fas fa-check-circle f19-balance-tick" aria-hidden="true"></i>
        </label>
    </div>
    @endforeach
    <div id="f19-balance-card" hidden class="mb-3">
        <label for="f19-balance-card-select">Carta</label>
        <select class="form-select" name="card" id="f19-balance-card-select">
            <option value="new">Paga con una nuova carta</option>
            @foreach($cards as $card)
            <option value="{{ $card->id }}">{{ strtoupper($card->brand??'Carta') }} •••• {{ $card->last4 }} – {{ $card->exp_month }}/{{ $card->exp_year }}</option>
            @endforeach
        </select>
    </div>
    <div id="f19-balance-bank" hidden class="alert alert-info py-2">Il pagamento con bonifico richiede 24 ore in più per la spedizione. Le coordinate saranno mostrate dopo la conferma.</div>
    <dl id="f19-extra-cod" hidden><div><dt>Supplemento contrassegno</dt><dd>€ 2,00</dd></div><div><dt>Nuovo totale ordine</dt><dd id="f19-balance-new-total"></dd></div></dl>
    <div class="f19-balance-due"><span id="f19-balance-due-label">Totale da pagare</span><strong id="f19-balance-due-amount">{{ $euro($b->due_cents) }}</strong></div>
    <button class="btn w-100 mt-3" id="f19-balance-submit" type="submit" disabled style="background:#008d83;color:white;border-radius:9px;font-weight:650;padding:12px">Seleziona un metodo di pagamento</button>
    <noscript><p>Attiva JavaScript per visualizzare e confermare la scelta del pagamento.</p></noscript>
</form>
<script>
(function(){
    const form=document.getElementById('f19-balance-select');
    if(!form)return;
    const btn=document.getElementById('f19-balance-submit');
    const due=Number(form.dataset.due), total=Number(form.dataset.total), fee=Number(form.dataset.fee);
    const euro=n=>new Intl.NumberFormat('it-IT',{style:'currency',currency:'EUR'}).format(n/100);
    const apple=form.querySelector('#f19-balance-applepay');
    if(apple){try{const ok=typeof window.ApplePaySession!=='undefined'&&window.ApplePaySession.canMakePayments();apple.hidden=!ok;apple.querySelector('input').disabled=!ok;}catch(e){apple.hidden=true;}}
    const labels={stripe:'Paga con Nexi',applepay:'Paga con Apple Pay',googlepay:'Paga con Google Pay',paypal:'Prosegui con PayPal',bank_transfer:'Conferma pagamento con bonifico',cash_on_delivery:'Conferma pagamento alla consegna'};
    function sync(){
        const method=form.querySelector('input[name="method"]:checked')?.value;
        const extra=method==='cash_on_delivery'&&!fee?200:0;
        document.getElementById('f19-balance-card').hidden=method!=='stripe';
        document.getElementById('f19-balance-bank').hidden=method!=='bank_transfer';
        document.getElementById('f19-extra-cod').hidden=extra===0;
        document.getElementById('f19-balance-new-total').textContent=euro(total+extra);
        document.getElementById('f19-balance-due-label').textContent=method==='cash_on_delivery'?'Totale alla consegna':'Totale da pagare';
        document.getElementById('f19-balance-due-amount').textContent=euro(due+extra);
        btn.disabled=!method;btn.textContent=labels[method]||'Seleziona un metodo di pagamento';
    }
    form.addEventListener('change',sync);sync();
    form.addEventListener('submit',function(e){
        if(!confirm('Confermi il metodo scelto e l’importo indicato?')){e.preventDefault();return;}
        btn.disabled=true;btn.textContent='Attendi…';
    });
})();
</script>
