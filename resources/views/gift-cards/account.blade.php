@extends('master')
@section('css')
<link rel="stylesheet" href="{{ asset('css/f19-account.css') }}?v={{ filemtime(public_path('css/f19-account.css')) }}">
@include('gift-cards.style')
<style>
/* Mantiene il contenuto Gift Card senza cambiare layout e variabili dell'account. */
.fa19-area .gc-account-content.gc-page{padding:0;background:transparent;}
</style>
@endsection
@section('content')
<main class="main">
<div class="user-area fa19-area">
<div class="container">
<header class="fa19-title"><h1>Riscatta Gift Card</h1></header>
<div class="row">
<div class="col-lg-3">
    @include('auth.settingsSideBar')
</div>
<div class="col-lg-9">
<div class="gc-page gc-account-content">
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<section class="gc-card"><div class="gc-line"><h2>Saldo Farmacia19</h2><strong style="font-size:28px">{{ \App\Services\F19GiftCards::money($balance) }}</strong></div>
<a href="{{ route('f19.wallet.index') }}">Vedi movimenti del saldo</a></section>
<section class="gc-card" id="riscatta"><h2>Riscatta Gift Card</h2>
<form method="post" action="{{ route('f19.gift.redeem') }}">@csrf
<label for="gc-code" class="gc-label">Codice ricevuto</label><input id="gc-code" class="gc-field gc-code mb-3" name="code" maxlength="80" autocomplete="off" placeholder="F19-XXXX-XXXX-..." required><button class="gc-btn">Riscatta Gift Card</button></form></section>
<section class="gc-card"><h2>Gift Card acquistate</h2>
@if(\App\Services\F19GiftCards::visible())<p><a href="{{ route('f19.gift.index') }}">Acquista una nuova Gift Card</a></p>@endif
@forelse($purchases as $g)
<div class="gc-line border-bottom"><div><strong>{{ \App\Services\F19GiftCards::money($g->amount_cents) }}</strong><br><span>{{ $g->recipient_name }} {{ $g->recipient_surname }}</span><br><small>{{ $g->created_at }}</small></div>
<div class="text-end">{{ ['pending'=>'Pagamento in verifica','failed'=>'Pagamento rifiutato','paid'=>$g->sent_at?'Inviata':'Da inviare','redeemed'=>'Riscattata','cancelled'=>'Annullata','refund_hold'=>'In verifica'][$g->status]??'In verifica' }}@if($g->status==='pending')<br><a href="{{ route('f19.gift.status',$g->reference) }}">Verifica</a>@endif</div></div>
@empty<p>Non hai ancora acquistato Gift Card da questo account.</p>@endforelse
{{ $purchases->links('pagination::bootstrap-5') }}
</section><section class="gc-card"><h2>Gift Card riscattate</h2>
@forelse($redeemed as $g)<div class="gc-line border-bottom"><div><strong>Gift Card Farmacia19</strong><br><small>{{ $g->redeemed_at }}</small></div><strong>+ {{ \App\Services\F19GiftCards::money($g->amount_cents) }}</strong></div>
@empty<p>Non hai ancora riscattato Gift Card.</p>@endforelse
{{ $redeemed->links('pagination::bootstrap-5') }}</section>
</div><!-- .gc-account-content -->
</div><!-- .col-lg-9 -->
</div><!-- .row -->
</div><!-- .container -->
</div><!-- .fa19-area -->
</main>
@endsection
