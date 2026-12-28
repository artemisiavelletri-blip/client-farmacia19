@php $b=$orderBalance; $euro=fn($n)=>\App\Services\F19OrderBalance::money((int)$n); @endphp
@if($b)
<section class="f19-od-card" style="margin-top:16px">
<h2>{{ $b->kind==='credit_checkout' ? 'Pagamento ordine' : 'Saldo ordine' }}</h2>
<dl>
@if($b->kind==='amendment')
<div><dt>Totale originale</dt><dd>{{ $euro($b->original_cents) }}</dd></div>
<div><dt>Totale aggiornato</dt><dd>{{ $euro($b->total_cents) }}</dd></div>
<div><dt>Importo già pagato</dt><dd>{{ $euro($b->original_paid_cents) }}</dd></div>
@elseif($b->original_paid_cents)<div><dt>Pagamento originale</dt><dd>{{ $euro($b->original_paid_cents) }}</dd></div>@endif
@if($b->wallet_used_cents)<div><dt>Credito utilizzato</dt><dd>{{ $euro($b->wallet_used_cents) }}</dd></div>@endif
@if($b->received_cents)<div><dt>Pagamento ricevuto</dt><dd>{{ $euro($b->received_cents) }}</dd></div>@endif
</dl>
@if(session('error'))<div class="alert alert-warning">{{ session('error') }}</div>@endif
@if($errors->any())<div class="alert alert-warning">{{ $errors->first() }}</div>@endif
@if($b->status==='due')
<div style="background:#fff4dd;border-radius:10px;padding:14px;margin-top:8px;color:#79531b"><strong>Importo da saldare</strong><h3 class="mt-1 mb-2">{{ $euro($b->due_cents) }}</h3><p>Completa il pagamento per procedere con l'ordine.</p></div>
@if($order->status!=='cancelled')
@if(in_array($b->kind,['amendment','credit_checkout'],true) && !($b->selected_payment_method??null))
@if(\App\Services\F19OrderBalance::selectionReady())
@include('auth.f19-balance-payment-methods')
@else<p>Metodi di pagamento temporaneamente non disponibili. Contatta l’assistenza.</p>@endif
@elseif(($b->selected_payment_method??null)==='stripe')
<div class="alert alert-info mt-3"><strong>Pagamento Nexi in verifica.</strong><p class="mb-0">Se hai già effettuato il pagamento, non ripeterlo. Ricarica la pagina per verificare lo stato oppure contatta l’assistenza.</p></div>
@else
<form method="post" action="{{ route('f19.wallet.pay',$order->id) }}" class="mt-2">@csrf<button type="submit" class="btn w-100" style="background:#ffc439;color:#003087;font-weight:700;border-radius:8px">{{ $b->paypal_order_id?'Riprendi pagamento PayPal':'Paga con PayPal' }}</button></form>
@if($b->paypal_order_id)<form method="post" action="{{ route('f19.wallet.pay.verify',$order->id) }}" class="mt-2">@csrf<button class="btn btn-outline-secondary w-100">Verifica pagamento</button></form>@endif
@endif
@endif
@elseif($b->status==='external_due')
@if(($b->selected_payment_method??$order->payment_method)==='cash_on_delivery')
<div class="alert alert-success mt-2"><strong>Pagamento alla consegna confermato</strong><h3 class="mt-2">{{ $euro($b->due_cents) }}</h3><p class="mb-0">Importo effettivo da versare al corriere.</p></div>
@else
<div class="alert alert-info mt-2"><strong>In attesa di bonifico</strong>
@include('partials.f19-bank-transfer-instructions',['bankAmount'=>$b->due_cents/100,'bankOrderNumber'=>$order->order_number])
<p class="mb-0">Il pagamento con bonifico richiede 24 ore in più per la spedizione.</p></div>
@endif
@elseif($b->status==='cancelled')<div class="alert alert-secondary mt-2">Ordine annullato.</div>
@elseif($b->excess_cents>0)
<div style="background:#e7f6ef;color:#087653;border-radius:10px;padding:14px;margin-top:8px">
<strong>{{ \App\Services\F19OrderBalance::excessResolution($b)==='refund'?'Rimborso parziale':'Saldo a tuo favore' }}</strong><h3 class="mt-1">{{ $euro($b->excess_cents) }}</h3>
@if($b->excess_status==='credited')<p>Credito accreditato sul tuo account.</p><a href="{{ route('f19.wallet.index') }}">Il mio saldo →</a>
@elseif($b->excess_status==='refunded')<p>Il rimborso parziale è stato registrato sul metodo di pagamento originale.</p>
@elseif(\App\Services\F19OrderBalance::excessResolution($b)==='refund')<p>È previsto un rimborso parziale sul metodo di pagamento originale. Il rimborso è in attesa di conferma da parte della farmacia.</p>
@else<p>Saldo da riconoscere secondo la modalità concordata con l'assistenza.</p>@endif
</div>
@else<div class="alert alert-success mt-2">Ordine completamente saldato.</div>@endif
@if($b->kind==='credit_checkout' && !$b->received_cents && !$b->paypal_capture_id && !\App\Services\F19OrderBalance::nexiPending($order->id) && !in_array($b->paypal_state,['capturing','capture_uncertain','completed']) && in_array($order->status,['pending','processing']) && !$order->tracking_number && $order->created_at>=now()->subHours(24))
<form method="post" action="{{ route('f19.wallet.cancel',$order->id) }}" class="mt-3">@csrf<label><input name="confirm" type="checkbox" value="1" required> Confermo l'annullamento dell'ordine.</label><button class="btn btn-outline-danger w-100">Annulla e recupera il credito</button></form>
@else
@if($order->status!=='cancelled')<small class="d-block mt-3">Per annullare o richiedere un rimborso contatta <a href="{{ url('/contact') }}">l'assistenza</a>.</small>@endif
@endif
</section>
@endif
