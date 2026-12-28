@extends('master')
@section('css')
@include('gift-cards.style')
@endsection
@section('content')
@php
$money=fn($n)=>\App\Services\F19GiftCards::money((int)$n);
$initial=old('amount',number_format(in_array(5000,$presets,true)?50:($presets[0]??$settings->min_cents)/100,2,'.',''));
$u=auth()->user();
@endphp
<main class="gc-page"><div class="container">
<h1>Gift Card Farmacia19</h1><p class="mb-4">Regala il benessere. Il destinatario potrà riscattare la Gift Card sul proprio saldo Farmacia19.</p>
@if($errors->any())<div class="alert alert-danger" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
<form id="gc-form" method="post" action="{{ route('f19.gift.purchase') }}">@csrf
<input type="hidden" name="nonce" value="{{ $nonce }}">
<div class="gc-grid"><div>
<div class="gc-card">
<div class="gc-hero mb-4"><div class="d-flex justify-content-between align-items-center"><strong>FARMACIA19</strong><i class="far fa-gift" aria-hidden="true"></i></div><div><small>GIFT CARD DIGITALE</small><h2 class="mt-2">Regala il benessere.</h2></div><div class="gc-value" data-gc-total>—</div></div>
<h2>Scegli l'importo</h2>
<div class="gc-options mb-3">@foreach($presets as $amount)<button type="button" class="gc-choice gc-amount" data-amount="{{ number_format($amount/100,2,'.','') }}">{{ $money($amount) }}</button>@endforeach
<button type="button" class="gc-choice" id="gc-custom">Personalizzato</button></div>
<label class="gc-label" for="gc-amount">Importo in euro</label>
<input id="gc-amount" name="amount" class="gc-field" type="number" step="0.01" min="{{ $settings->min_cents/100 }}" max="{{ $settings->max_cents/100 }}" inputmode="decimal" value="{{ str_replace(',','.', $initial) }}" required>
<div class="gc-note mt-2">Da {{ $money($settings->min_cents) }} a {{ $money($settings->max_cents) }}. Puoi scegliere un importo diverso dai tagli rapidi.</div>
</div>
<section class="gc-card"><div class="gc-section-head"><i class="far fa-user" aria-hidden="true"></i><h2>Dati del mittente</h2></div>
<div class="gc-form-grid">
@foreach(['sender_name'=>['Nome',$u?->name],'sender_surname'=>['Cognome',$u?->surname],'sender_email'=>['Email',$u?->email]] as $key=>[$label,$value])
<div class="{{ $key==='sender_email'?'gc-span':'' }}"><label class="gc-label" for="{{ $key }}">{{ $label }}</label><input id="{{ $key }}" class="gc-field" name="{{ $key }}" type="{{ $key==='sender_email'?'email':'text' }}" maxlength="{{ $key==='sender_email'?254:100 }}" value="{{ old($key,$value) }}" required></div>
@endforeach
<div class="gc-span gc-note">Riceverai la conferma di acquisto a questo indirizzo.</div></div></section>
<section class="gc-card"><div class="gc-section-head"><i class="far fa-gift" aria-hidden="true"></i><h2>Dati del destinatario</h2></div>
<div class="gc-form-grid">
@foreach(['recipient_name'=>'Nome','recipient_surname'=>'Cognome','recipient_email'=>'Email','recipient_email_confirmation'=>'Conferma email'] as $key=>$label)
<div class="{{ str_contains($key,'email')?'gc-span':'' }}"><label class="gc-label" for="{{ $key }}">{{ $label }}</label><input id="{{ $key }}" class="gc-field" name="{{ $key }}" type="{{ str_contains($key,'email')?'email':'text' }}" maxlength="{{ str_contains($key,'email')?254:100 }}" value="{{ old($key) }}" required></div>
@endforeach
<div class="gc-span"><label class="gc-label" for="message">Messaggio di auguri (facoltativo)</label><textarea class="gc-field" id="message" name="message" maxlength="500" rows="3">{{ old('message') }}</textarea></div></div></section>
<section class="gc-card"><div class="gc-section-head"><i class="far fa-calendar" aria-hidden="true"></i><h2>Quando inviarla?</h2></div>
<input type="hidden" name="delivery" id="gc-delivery" value="{{ old('delivery','now') }}">
<button type="button" class="gc-choice gc-pay gc-delivery" data-value="now"><i class="far fa-envelope" aria-hidden="true"></i><span>Invia subito<br><small>Dopo la conferma del pagamento</small></span><i class="fa fa-check-circle gc-check" aria-hidden="true"></i></button>
<button type="button" class="gc-choice gc-pay gc-delivery" data-value="later"><i class="far fa-calendar" aria-hidden="true"></i><span>Programma invio<br><small>Alle 8:00 del giorno scelto (ora italiana)</small></span><i class="fa fa-check-circle gc-check" aria-hidden="true"></i></button>
<div id="gc-date-wrap" hidden><label class="gc-label" for="gc-date">Data invio</label><input id="gc-date" class="gc-field" type="date" name="delivery_date" value="{{ old('delivery_date') }}" min="{{ now('Europe/Rome')->addDay()->toDateString() }}" max="{{ now('Europe/Rome')->addYear()->toDateString() }}"></div>
</section>
</div><div class="gc-sticky">
<section class="gc-card"><h2>Metodo di pagamento</h2>
<input type="hidden" name="method" id="gc-method" value="{{ old('method',$nexi?'card':($paypal?'paypal':'')) }}">
@if($nexi)
<button type="button" class="gc-choice gc-pay gc-method" data-value="card"><i class="far fa-credit-card" aria-hidden="true"></i>Paga con carta<i class="fa fa-check-circle gc-check" aria-hidden="true"></i></button>
<button hidden type="button" class="gc-choice gc-pay gc-method" data-value="applepay" id="gc-apple"><i class="fab fa-apple-pay" aria-hidden="true"></i>Apple Pay<i class="fa fa-check-circle gc-check" aria-hidden="true"></i></button>
<button hidden type="button" class="gc-choice gc-pay gc-method" data-value="googlepay" id="gc-google"><img src="{{ asset('img/payment/google-pay.svg') }}" alt="">Google Pay<i class="fa fa-check-circle gc-check" aria-hidden="true"></i></button>
@endif
@if($paypal)<button type="button" class="gc-choice gc-pay gc-method" data-value="paypal"><i class="fab fa-paypal" aria-hidden="true"></i>PayPal<i class="fa fa-check-circle gc-check" aria-hidden="true"></i></button>@endif
@if(!$nexi&&!$paypal)<p>Il pagamento non è disponibile al momento.</p>@endif
</section>
<section class="gc-card"><h2>Riepilogo acquisto</h2><div class="gc-line"><span>Gift Card digitale</span><strong data-gc-total>—</strong></div><div class="gc-line"><span>Consegna digitale</span><strong>Gratuita</strong></div><hr><div class="gc-line"><strong>Totale da pagare</strong><strong data-gc-total style="font-size:25px">—</strong></div>
<details class="my-3"><summary>Condizioni di utilizzo</summary><p class="gc-note mt-2">Il codice viene emesso dopo il pagamento confermato ed è riscattabile una sola volta su un account Farmacia19. Il valore confluisce nel saldo disponibile per gli acquisti consentiti. L'acquisto non include spedizione di prodotti. Validità codice: {{ $settings->valid_days ? $settings->valid_days.' giorni dall’emissione' : 'nessuna scadenza programmata' }}. Per assistenza contatta info@farmacia19.it.</p></details>
<label class="d-flex align-items-start gap-2 my-3"><input type="checkbox" name="terms" value="1" required @checked(old('terms'))><span>Accetto le condizioni di acquisto e utilizzo della Gift Card.</span></label>
<p class="gc-note">I dati del destinatario sono utilizzati per consegnare il regalo. <a href="{{ url('/privacy-policy') }}#gift-card-privacy">Privacy Policy</a>.</p>
<button id="gc-submit" class="gc-btn" @disabled(!$nexi&&!$paypal)>Acquista Gift Card</button>
<p class="gc-note text-center mt-2">Pagamento sicuro · Consegna via email</p>
</section></div></div></form></div></main>
<script>
(()=>{const form=document.getElementById('gc-form'),amount=document.getElementById('gc-amount'),method=document.getElementById('gc-method'),delivery=document.getElementById('gc-delivery');
const currency=new Intl.NumberFormat('it-IT',{style:'currency',currency:'EUR'}),quick=[...document.querySelectorAll('.gc-amount')],custom=document.getElementById('gc-custom');
function totals(){const n=amount.valueAsNumber,ok=Number.isFinite(n)&&amount.validity.valid;document.querySelectorAll('[data-gc-total]').forEach(x=>x.textContent=ok?currency.format(n):'—');let matched=false;quick.forEach(x=>{const chosen=ok&&Math.round(Number(x.dataset.amount)*100)===Math.round(n*100);x.classList.toggle('selected',chosen);x.setAttribute('aria-pressed',String(chosen));matched=matched||chosen});custom.classList.toggle('selected',!matched);custom.setAttribute('aria-pressed',String(!matched))}
quick.forEach(x=>x.addEventListener('click',()=>{amount.value=x.dataset.amount;totals()}));custom.addEventListener('click',()=>{amount.focus();amount.select()});amount.addEventListener('input',totals);totals();
function select(selector,field){document.querySelectorAll(selector).forEach(btn=>{const on=btn.dataset.value===field.value&&!btn.hidden;btn.classList.toggle('selected',on);btn.setAttribute('aria-pressed',String(on))})}
function syncDelivery(){select('.gc-delivery',delivery);const later=delivery.value==='later';document.getElementById('gc-date-wrap').hidden=!later;document.getElementById('gc-date').required=later}
document.querySelectorAll('.gc-delivery').forEach(x=>x.addEventListener('click',()=>{delivery.value=x.dataset.value;syncDelivery()}));syncDelivery();
function syncMethod(){let visible=[...document.querySelectorAll('.gc-method')].filter(x=>!x.hidden);if(!visible.some(x=>x.dataset.value===method.value))method.value=visible[0]?.dataset.value||'';select('.gc-method',method)}
document.querySelectorAll('.gc-method').forEach(x=>x.addEventListener('click',()=>{method.value=x.dataset.value;syncMethod()}));
try{if(window.ApplePaySession&&ApplePaySession.canMakePayments())document.getElementById('gc-apple')?.removeAttribute('hidden')}catch(e){}
const google=document.getElementById('gc-google');
if(google&&window.PaymentRequest){try{const request=new PaymentRequest([{supportedMethods:'https://google.com/pay',data:{apiVersion:2,apiVersionMinor:0,allowedPaymentMethods:[{type:'CARD',parameters:{allowedAuthMethods:['PAN_ONLY','CRYPTOGRAM_3DS'],allowedCardNetworks:['VISA','MASTERCARD']}}]}}],{total:{label:'Gift Card',amount:{currency:'EUR',value:'1.00'}}});request.canMakePayment().then(ok=>{if(ok){google.hidden=false;syncMethod()}}).catch(()=>{})}catch(e){}}
syncMethod();
form.addEventListener('submit',e=>{if(!method.value){e.preventDefault();return}let a=document.getElementById('recipient_email'),b=document.getElementById('recipient_email_confirmation');if(a.value.trim()!==b.value.trim()){e.preventDefault();b.setCustomValidity('Gli indirizzi email non coincidono.');b.reportValidity();return}document.getElementById('gc-submit').disabled=true});document.getElementById('recipient_email_confirmation').addEventListener('input',e=>e.target.setCustomValidity(''));document.getElementById('recipient_email').addEventListener('input',()=>document.getElementById('recipient_email_confirmation').setCustomValidity(''));window.addEventListener('pageshow',e=>{if(e.persisted)document.getElementById('gc-submit').disabled=!method.value});
})();
</script>
@endsection
