@extends('master')
@section('css')
<style>
.f19-details { background: #f0f7f8; padding: 48px 0 56px; color: #07364c; }
.f19-details .details-wrap { max-width: 930px; margin: auto; }
.f19-details .details-intro { text-align: center; margin-bottom: 30px; }
.f19-details .details-icon { display: inline-flex; align-items: center; justify-content: center; width: 52px; height: 52px; border: 3px solid #c5e9e3; border-radius: 50%; color: #00866e; font-size: 24px; margin-bottom: 12px; background: #e6f5f2; }
.f19-details .details-intro h1 { font-size: clamp(24px, 3vw, 32px); font-weight: 750; color: #07364c; margin-bottom: 8px; }
.f19-details .details-intro p { color: #526371; font-size: 15px; }
.f19-details .details-card.login-form { padding: 20px; border-radius: 22px; background: #fff; box-shadow: 0 5px 22px rgba(7,54,76,.09); margin-bottom: 22px; }
.f19-details .details-heading { display: flex; align-items: center; gap: 14px; padding: 10px 14px; border-radius: 13px; background: #e0f3ef; margin: 0 0 18px; }
.f19-details .details-heading h2 { font-size: 20px; font-weight: 700; color: #07364c; margin: 0; }
.f19-details .details-heading > i { margin-left: auto; font-size: 23px; color: #00866e; }
.f19-details .details-step { display: inline-flex; align-items: center; justify-content: center; width: 34px; height: 34px; flex: 0 0 34px; border-radius: 50%; background: #00866e; color: white; font-size: 17px; font-weight: 700; }
.f19-details .form-group { margin-bottom: 16px; }
.f19-details .form-group label { font-size: 14px; font-weight: 600; color: #07364c; margin-bottom: 5px; }
.f19-details .required-mark { color: #c62828; }
.f19-details .details-input { position: relative; }
.f19-details .details-input > i { position: absolute; top: 50%; left: 15px; transform: translateY(-50%); color: #00866e; pointer-events: none; font-size: 16px; }
.f19-details .form-group .details-input .form-control { min-height: 48px; height: auto; padding: 11px 14px 11px 43px; border: 1px solid #d4dfe3; border-radius: 10px; font-size: 15px; color: #173c50; background: #fff; }
.f19-details .form-group .form-control:focus { border-color: #03a297; box-shadow: 0 0 0 3px rgba(3,162,151,.10); }
.f19-details .form-check { padding-left: 1.75rem; margin: 8px 4px; }
.f19-details .form-check-input { width: 18px; height: 18px; margin-left: -1.75rem; margin-top: 3px; }
.f19-details .form-check-input:checked { background-color: #00866e; border-color: #00866e; }
.f19-details .form-check-label { color: #07364c; font-weight: 500; cursor: pointer; }
.f19-details #shipping-fields { margin-top: 22px; border: 0; padding: 0; min-width: 0; }
.f19-details [hidden] { display: none !important; }
.f19-details .city-results { max-height: 220px; overflow-y: auto; margin-top: 4px; }
.f19-details .details-actions { text-align: center; margin-top: 26px; }
.f19-details .details-actions .theme-btn { background: #00866e; border-radius: 12px; width: 100%; max-width: 420px; min-height: 50px; font-size: 15px; font-weight: 700; text-transform: none; box-shadow: 0 5px 15px rgba(0,134,110,.15); }
.f19-details .details-actions .theme-btn i { margin-left: 10px; }
.f19-details .details-back { display: inline-flex; align-items: center; gap: 9px; color: #07364c; font-weight: 500; margin-top: 20px; }
.f19-details .details-back i { color: #00866e; }
@media (max-width: 575px) { .f19-details { padding: 28px 0 36px; } .f19-details .details-card.login-form { padding: 14px; border-radius: 17px; } .f19-details .details-heading { gap: 9px; padding: 9px; } .f19-details .details-heading h2 { font-size: 17px; } .f19-details .details-heading > i { font-size: 19px; } }
</style>
@endsection
@section('content')
<main class="main f19-details">
<div class="container"><div class="details-wrap">
<header class="details-intro">
<span class="details-icon"><i class="fas fa-shopping-cart" aria-hidden="true"></i></span>
<h1>Completa i dati del tuo ordine</h1>
<p>Salveremo questi dati per i tuoi prossimi acquisti. Potrai modificarli in qualsiasi momento.</p>
</header>
@if($errors->any())
<div class="alert alert-danger" role="alert"><ul>
@foreach($errors->all() as $error)
<li>{{ $error }}</li>
@endforeach
</ul></div>
@endif
@if(session('error'))
<div class="alert alert-danger" role="alert">{{ session('error') }}</div>
@endif
@if($user->user_type != 0)
<div class="login-form details-card">
<p>Completa gli indirizzi aziendali prima di proseguire.</p>
<a href="/settings/edit-address/billing">Fatturazione</a> · <a href="/settings/shipping-address">Spedizione</a>
</div>
@else
<form method="POST" action="{{ route('cart.checkout_details') }}" id="checkout-details">
@csrf
<section class="login-form details-card" aria-labelledby="billing-heading">
<div class="details-heading"><span class="details-step">1</span><h2 id="billing-heading">Dati di fatturazione</h2><i class="fas fa-file-invoice" aria-hidden="true"></i></div>
<div class="row">
<div class="col-md-6 form-group"><label for="name">Nome <span class="required-mark" aria-hidden="true">*</span></label><div class="details-input"><i class="fas fa-user" aria-hidden="true"></i><input class="form-control" id="name" name="name" value="{{ old('name',$user->name) }}" placeholder="Inserisci il nome" autocomplete="given-name" required maxlength="255"></div></div>
<div class="col-md-6 form-group"><label for="surname">Cognome <span class="required-mark" aria-hidden="true">*</span></label><div class="details-input"><i class="fas fa-user" aria-hidden="true"></i><input class="form-control" id="surname" name="surname" value="{{ old('surname',$user->surname) }}" placeholder="Inserisci il cognome" autocomplete="family-name" required maxlength="255"></div></div>
<div class="col-12 form-group"><label for="cf">Codice fiscale <span class="required-mark" aria-hidden="true">*</span></label><div class="details-input"><i class="fas fa-id-card" aria-hidden="true"></i><input class="form-control" id="cf" name="cf" value="{{ old('cf',$user->cf) }}" placeholder="Inserisci il codice fiscale" autocomplete="off" required maxlength="16"></div></div>
</div>
@include('cart.checkout-address-fields',['prefix'=>'','saved'=>$billing])
</section>
<section class="login-form details-card" aria-labelledby="shipping-heading">
<div class="details-heading"><span class="details-step">2</span><h2 id="shipping-heading">Dati di spedizione</h2><i class="fas fa-truck" aria-hidden="true"></i></div>
<input type="hidden" name="same" value="0">
<div class="form-check"><input type="checkbox" class="form-check-input" name="same" value="1" id="same" @if(old('same', !$shipping ? 1 : 0)) checked @endif aria-controls="shipping-fields"><label class="form-check-label" for="same">Spedisci all'indirizzo di fatturazione</label></div>
<fieldset id="shipping-fields" @if(old('same', !$shipping ? 1 : 0)) hidden disabled @endif>
<div class="form-group"><label for="recipient_name">Destinatario <span class="required-mark" aria-hidden="true">*</span></label><div class="details-input"><i class="fas fa-user" aria-hidden="true"></i><input class="form-control" id="recipient_name" name="recipient_name" value="{{ old('recipient_name',$shipping?->recipient_name ?? ($user->name.' '.$user->surname)) }}" placeholder="Nome e cognome del destinatario" autocomplete="shipping name" required maxlength="255"></div></div>
@include('cart.checkout-address-fields',['prefix'=>'shipping_','saved'=>$shipping])
</fieldset>
</section>
<div class="details-actions"><button class="theme-btn" type="submit">Salva e continua al pagamento <i class="fas fa-chevron-right" aria-hidden="true"></i></button></div>
</form>
@endif
<div class="text-center"><a class="details-back" href="{{ route('cart.shop_cart') }}"><i class="fas fa-arrow-left" aria-hidden="true"></i> Torna al carrello</a></div>
</div></div>
</main>
<script>
document.addEventListener('DOMContentLoaded', () => {
 const same = document.getElementById('same'), shipping = document.getElementById('shipping-fields');
 if (!same) return;
 const toggle = () => { shipping.hidden = same.checked; shipping.disabled = same.checked; same.setAttribute('aria-expanded', String(!same.checked)); };
 same.addEventListener('change', toggle); toggle();
 document.querySelectorAll('[data-city-search]').forEach(input => {
  const hidden = document.getElementById(input.dataset.citySearch), results = document.getElementById(hidden.id+'-results');
  let seq = 0;
  input.addEventListener('input', async () => {
   const current = ++seq; hidden.value = ''; results.replaceChildren();
   if (input.value.trim().length < 2) return;
   try {
    const response = await fetch(@json(route('cities.search'))+'?q='+encodeURIComponent(input.value));
    if (!response.ok) return;
    const cities = await response.json(); if (current !== seq) return;
    cities.forEach(city => { const button = document.createElement('button'); button.type='button'; button.className='list-group-item list-group-item-action'; button.textContent=city.name+' ('+city.province+')'; button.addEventListener('click',()=>{input.value=button.textContent; hidden.value=city.id; results.replaceChildren();}); results.append(button); });
   } catch(e) { if(current===seq) results.textContent='Ricerca non disponibile. Riprova.'; }
  });
 });
 document.getElementById('checkout-details').addEventListener('submit', event => {
  for(const input of document.querySelectorAll('[data-city-search]')) {
   if(input.matches(':disabled')) continue;
   if(!document.getElementById(input.dataset.citySearch).value){event.preventDefault(); input.focus(); alert('Seleziona un comune dai risultati della ricerca.'); break;}
  }
 });
});
</script>
@endsection
