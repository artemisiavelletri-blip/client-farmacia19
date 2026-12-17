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
.f19-details .city-picker { position: relative; }
.f19-details .city-results { position: absolute; top: 100%; left: 0; right: 0; z-index: 1050; max-height: 260px; overflow-y: auto; overscroll-behavior: contain; margin-top: 6px; background: white; border: 1px solid #d4dfe3; border-radius: 12px; box-shadow: 0 10px 28px rgba(7,54,76,.15); }
.f19-details .city-option { display: flex; gap: 12px; align-items: center; padding: 11px 15px; width: 100%; text-align: left; background: white; border: 0; border-bottom: 1px solid #edf2f3; color: #07364c; cursor: pointer; }
.f19-details .city-option:hover, .f19-details .city-option[aria-selected="true"] { background: #e0f3ef; }
.f19-details .city-option i { color: #00866e; }
.f19-details .city-option strong, .f19-details .city-option small { display: block; }
.f19-details .city-option small, .f19-details .city-hint { color: #526371; font-size: 13px; }
.f19-details .city-status { padding: 12px 15px; color: #526371; font-size: 14px; }
.f19-details .city-hint { display: block; margin-top: 5px; }
.f19-details .city-hint.is-error { color: #b42318; }
.f19-details .city-picker .form-control { padding-right: 45px !important; }
.f19-details .city-clear { position: absolute; right: 5px; top: 5px; width: 38px; height: 38px; border: 0; background: transparent; color: #526371; font-size: 22px; cursor: pointer; }
.f19-details .city-picker.is-selected .form-control { border-color: #00866e; }
.f19-details .details-card { overflow: visible; }
.f19-details .details-actions { text-align: center; margin-top: 26px; }
.f19-details .details-actions .theme-btn { background: #00866e; border-radius: 12px; width: 100%; max-width: 420px; min-height: 50px; font-size: 15px; font-weight: 700; text-transform: none; box-shadow: 0 5px 15px rgba(0,134,110,.15); }
.f19-details .details-actions .theme-btn i { margin-left: 10px; }
.f19-details .details-back { display: inline-flex; align-items: center; gap: 9px; color: #07364c; font-weight: 500; margin-top: 20px; }
.f19-details .details-back i { color: #00866e; }
@media (max-width: 575px) { .f19-details { padding: 28px 0 36px; } .f19-details .details-card.login-form { padding: 14px; border-radius: 17px; } .f19-details .details-heading { gap: 9px; padding: 9px; } .f19-details .details-heading h2 { font-size: 17px; } .f19-details .details-heading > i { font-size: 19px; } }
</style>
@include('cart.purchase-style')
@endsection
@section('content')
<main class="main f19-details f19-purchase f19-details-page">
<div class="container">
@include('cart.purchase-progress', ['stage' => 'shipping'])
<div class="details-wrap">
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
 const endpoint = @json(route('cities.search'));
 document.querySelectorAll('[data-city-search]').forEach(input => {
  const hidden = document.getElementById(input.dataset.citySearch), picker = input.closest('.city-picker');
  const results = document.getElementById(hidden.id+'-results'), hint = document.getElementById(hidden.id+'-hint'), clear = picker.querySelector('.city-clear');
  let seq = 0, timer, controller, options = [], active = -1;
  const cancel = () => { ++seq; clearTimeout(timer); if(controller) controller.abort(); };
  const close = () => { cancel(); results.hidden = true; results.replaceChildren(); options=[]; active=-1; input.setAttribute('aria-expanded','false'); input.removeAttribute('aria-activedescendant'); };
  const update = () => { picker.classList.toggle('is-selected',!!hidden.value); clear.hidden = !input.value; hint.classList.remove('is-error'); hint.textContent = hidden.value ? 'Comune selezionato' : 'Digita almeno 2 caratteri e seleziona un comune.'; input.setCustomValidity(''); };
  const show = () => { results.hidden=false; input.setAttribute('aria-expanded','true'); };
  const status = text => { results.replaceChildren(); options=[]; active=-1; input.removeAttribute('aria-activedescendant'); const el=document.createElement('div'); el.className='city-status'; el.setAttribute('role','status'); el.textContent=text; results.append(el); show(); };
  const choose = city => { input.value=city.name+(city.province?' ('+city.province+')':''); hidden.value=city.id; close(); update(); input.focus(); };
  const search = () => {
   close(); update(); const query=input.value.trim(); if(query.length<2 || hidden.value) return;
   const current=seq; status('Ricerca dei comuni…');
   timer=setTimeout(async()=>{
    controller=new AbortController();
    try {
     const response=await fetch(endpoint+'?checkout=1&q='+encodeURIComponent(query),{signal:controller.signal,headers:{Accept:'application/json'}});
     if(!response.ok) throw new Error('HTTP '+response.status);
     const cities=await response.json(); if(current!==seq || input.matches(':disabled')) return;
     if(!Array.isArray(cities)) throw new Error('Risposta non valida');
     if(!cities.length){status('Nessun comune trovato. Prova con un altro nome.');return;}
     results.replaceChildren(); options=[];
     cities.forEach((city,i)=>{
      const button=document.createElement('div'); button.className='city-option'; button.id=hidden.id+'-option-'+i; button.setAttribute('role','option'); button.setAttribute('aria-selected','false');
      const icon=document.createElement('i'); icon.className='fas fa-map-marker-alt'; icon.setAttribute('aria-hidden','true');
      const content=document.createElement('span'), name=document.createElement('strong'), detail=document.createElement('small');
      name.textContent=city.name+(city.province?' ('+city.province+')':''); detail.textContent=city.region||city.province||''; content.append(name,detail); button.append(icon,content);
      button.addEventListener('pointerdown',e=>{if(e.pointerType==='mouse') e.preventDefault();}); button.addEventListener('click',()=>choose(city)); results.append(button); options.push({button,city});
     }); show();
    } catch(e){if(current===seq && e.name!=='AbortError') status('Ricerca non disponibile. Modifica il testo per riprovare.');}
   },250);
  };
  input.addEventListener('input',()=>{hidden.value=''; search();});
  input.addEventListener('focus',()=>{if(!hidden.value && results.hidden) search();});
  input.addEventListener('keydown',e=>{
   if(e.key==='Escape'){close();return;}
   if(!options.length || results.hidden)return;
   if(e.key==='ArrowDown'||e.key==='ArrowUp'){
    e.preventDefault(); active=e.key==='ArrowDown'?(active+1)%options.length:(active<=0?options.length-1:active-1);
    options.forEach((o,i)=>o.button.setAttribute('aria-selected',String(i===active))); input.setAttribute('aria-activedescendant',options[active].button.id); options[active].button.scrollIntoView({block:'nearest'});
   } else if(e.key==='Enter'){e.preventDefault(); if(active>=0)choose(options[active].city);}
   else if(e.key==='Tab')close();
  });
  clear.addEventListener('click',()=>{input.value='';hidden.value='';close();update();input.focus();});
  document.addEventListener('pointerdown',e=>{if(!picker.contains(e.target))close();});
  same.addEventListener('change',()=>{if(input.matches(':disabled'))close();});
  input.addEventListener('invalid',()=>{hint.classList.add('is-error');});
  update();
 });
 document.getElementById('checkout-details').addEventListener('submit', event => {
  for(const input of document.querySelectorAll('[data-city-search]')) {
   if(input.matches(':disabled')) continue;
   if(!document.getElementById(input.dataset.citySearch).value){event.preventDefault(); input.focus(); input.setCustomValidity('Seleziona un comune dai suggerimenti.'); input.reportValidity(); break;}
  }
 });
});
</script>
@endsection
