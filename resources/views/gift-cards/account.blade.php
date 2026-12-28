@extends('master')
@section('css')
<link rel="stylesheet" href="{{ asset('css/f19-account.css') }}?v={{ filemtime(public_path('css/f19-account.css')) }}">
@include('gift-cards.style')
<style>
/* Mantiene il contenuto Gift Card senza cambiare layout e variabili dell'account. */
.fa19-area .gc-account-content.gc-page{padding:0;background:transparent;}
.gc-account-content .gc-account-header{display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;margin-bottom:14px}
.gc-account-content .gc-account-header h2{margin:0}
.gc-account-content .gc-account-balance{font-size:28px;line-height:1.2;color:#007e75;white-space:nowrap}
.gc-account-content .gc-account-actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:12px}
.gc-account-content .gc-card a.gc-account-action{display:inline-flex;align-items:center;justify-content:center;gap:9px;min-height:42px;padding:9px 15px;border:1px solid #00857b;border-radius:9px;background:#fff;color:#006f68;font-size:14px;font-weight:650;line-height:1.35;text-decoration:none;text-align:center;transition:background .15s ease,border-color .15s ease,color .15s ease}
.gc-account-content .gc-card a.gc-account-action:hover{background:#e5f5f1;color:#005750;border-color:#006f68}
.gc-account-content .gc-card a.gc-account-action--primary{background:#00857b;color:white}
.gc-account-content .gc-card a.gc-account-action--primary:hover{background:#006c64;color:white}
.gc-account-content .gc-card a.gc-account-action--small{min-height:34px;padding:6px 11px;margin-top:7px;font-size:13px}
.gc-account-content .gc-account-header + p:last-child{margin-bottom:0}
@media(max-width:575.98px){
    .gc-account-content .gc-account-header{gap:12px}
    .gc-account-content .gc-account-header .gc-account-action,
    .gc-account-content .gc-account-actions .gc-account-action{width:100%}
    .gc-account-content .gc-account-balance{font-size:24px}
}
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
<section class="gc-card">
<div class="gc-account-header"><h2>Saldo Farmacia19</h2><strong class="gc-account-balance">{{ \App\Services\F19GiftCards::money($balance) }}</strong></div>
<div class="gc-account-actions">
    <a class="gc-account-action" href="{{ route('f19.wallet.index') }}"><i class="fas fa-wallet" aria-hidden="true"></i> Vedi movimenti del saldo <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
</div>
</section>
<section class="gc-card" id="riscatta"><h2>Riscatta Gift Card</h2>
<form method="post" action="{{ route('f19.gift.redeem') }}">@csrf
<label for="gc-code" class="gc-label">Codice ricevuto</label><input id="gc-code" class="gc-field gc-code mb-3" name="code" maxlength="80" autocomplete="off" placeholder="F19-XXXX-XXXX-..." required><button class="gc-btn">Riscatta Gift Card</button></form></section>
<section class="gc-card">
<div class="gc-account-header">
    <h2>Gift Card acquistate</h2>
    @if(\App\Services\F19GiftCards::visible())
        <a class="gc-account-action gc-account-action--primary" href="{{ route('f19.gift.index') }}"><i class="fas fa-gift" aria-hidden="true"></i> Acquista una nuova Gift Card</a>
    @endif
</div>
@forelse($purchases as $g)
<div class="gc-line border-bottom"><div><strong>{{ \App\Services\F19GiftCards::money($g->amount_cents) }}</strong><br><span>{{ $g->recipient_name }} {{ $g->recipient_surname }}</span><br><small>{{ $g->created_at }}</small></div>
<div class="text-end">{{ ['pending'=>'Pagamento in verifica','failed'=>'Pagamento rifiutato','paid'=>$g->sent_at?'Inviata':'Da inviare','redeemed'=>'Riscattata','cancelled'=>'Annullata','refund_hold'=>'In verifica'][$g->status]??'In verifica' }}@if($g->status==='pending')<br><a class="gc-account-action gc-account-action--small" href="{{ route('f19.gift.status',$g->reference) }}"><i class="fas fa-sync-alt" aria-hidden="true"></i> Verifica</a>@endif</div></div>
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
