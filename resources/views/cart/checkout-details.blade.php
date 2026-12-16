@extends('master')
@section('content')
<main class="main"><div class="container pt-80 pb-80"><div class="row justify-content-center"><div class="col-lg-8">
<div class="user-card p-4">
<h3 class="mb-3">Completa i dati del tuo ordine</h3>
<p class="mb-3">Salveremo questi dati per i tuoi prossimi acquisti. Potrai modificarli in qualsiasi momento.</p>
@if($errors->any())<div class="alert alert-danger"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
@if($user->user_type != 0)
<p>Completa gli indirizzi aziendali prima di proseguire.</p>
<a href="/settings/edit-address/billing">Fatturazione</a> · <a href="/settings/shipping-address">Spedizione</a>
@else
<form method="POST" action="{{ route('cart.checkout_details') }}" id="checkout-details">
@csrf
<h4 class="mb-3">1. Dati di fatturazione</h4>
<div class="row">
@foreach(['name'=>['Nome',$user->name],'surname'=>['Cognome',$user->surname],'cf'=>['Codice fiscale',$user->cf]] as $key=>$field)
<div class="col-md-6 mb-3"><label for="{{ $key }}">{{ $field[0] }}</label><input class="form-control" id="{{ $key }}" name="{{ $key }}" value="{{ old($key,$field[1]) }}" required maxlength="{{ $key === 'cf' ? 16 : 255 }}"></div>
@endforeach
</div>
@include('cart.checkout-address-fields',['prefix'=>'','saved'=>$billing])
<h4 class="mt-4 mb-3">2. Dati di spedizione</h4>
<input type="hidden" name="same" value="0">
<div class="form-check mb-3"><input type="checkbox" class="form-check-input" name="same" value="1" id="same" @checked(old('same', !$shipping ? 1 : 0))><label class="form-check-label" for="same">Spedisci all'indirizzo di fatturazione</label></div>
<fieldset id="shipping-fields">
<div class="mb-3"><label for="recipient_name">Destinatario</label><input class="form-control" id="recipient_name" name="recipient_name" value="{{ old('recipient_name',$shipping?->recipient_name ?? ($user->name.' '.$user->surname)) }}" required maxlength="255"></div>
@include('cart.checkout-address-fields',['prefix'=>'shipping_','saved'=>$shipping])
</fieldset>
<button class="theme-btn mt-3" type="submit">Salva e continua al pagamento</button>
</form>
@endif
<a class="d-inline-block mt-3" href="{{ route('cart.shop_cart') }}">Torna al carrello</a>
</div></div></div></div></main>
<script>
document.addEventListener('DOMContentLoaded', () => {
 const same = document.getElementById('same'), shipping = document.getElementById('shipping-fields');
 if (!same) return;
 const toggle = () => { shipping.hidden = same.checked; shipping.disabled = same.checked; };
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
