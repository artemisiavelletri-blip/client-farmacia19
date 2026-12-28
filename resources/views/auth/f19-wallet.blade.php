@extends('master')
@section('css')
<link rel="stylesheet" href="{{ asset('css/f19-account.css') }}">
<style>
.f19-wallet-hero{background:#07364b;color:white;border-radius:16px;padding:26px;margin-bottom:16px}
.f19-wallet-hero h2{color:#fff;font-size:36px;margin:9px 0 15px}
.f19-wallet-hero a{background:#009b91;color:white;border-radius:9px;padding:12px 18px;display:inline-block;font-weight:650}
.f19-wallet-kpis{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:16px}
.f19-wallet-kpis>div{background:white;border:1px solid #e1eaeb;border-radius:12px;padding:16px}.f19-wallet-kpis strong{display:block;color:#087e76;font-size:21px}
.f19-wallet-entry{display:flex;align-items:center;gap:14px;padding:14px 0;border-bottom:1px solid #e5ebec}.f19-wallet-entry:last-child{border:0}.f19-wallet-entry .f19-wallet-icon{width:42px;height:42px;flex-shrink:0;border-radius:50%;background:#e8f5f2;color:#087e76;display:grid;place-items:center}
.f19-wallet-entry>div:nth-child(2){flex:1;min-width:0;overflow-wrap:anywhere}.f19-wallet-entry small{display:block;color:#667980}.f19-wallet-entry a{color:#087e76}.f19-wallet-credit{font-weight:700;color:#087e76;white-space:nowrap}.f19-wallet-debit{font-weight:700;color:#08364b;white-space:nowrap}@media(max-width:480px){.f19-wallet-hero{padding:18px}.f19-wallet-entry{gap:9px}.f19-wallet-entry .f19-wallet-icon{width:32px;height:32px}}
</style>
@endsection
@section('content')
@php $euro=fn($n)=>\App\Services\F19OrderBalance::money((int)$n); @endphp
<main class="main"><div class="user-area fa19-area"><div class="container">
<header class="fa19-title"><h1>Il mio saldo</h1></header>
<div class="row"><div class="col-lg-3">@include('auth.settingsSideBar')</div><div class="col-lg-9">
<div class="f19-wallet-hero"><i class="fas fa-wallet" aria-hidden="true"></i> Credito Farmacia19 <div class="mt-3">Saldo disponibile</div><h2>{{ $euro($balance) }}</h2><p>Utilizza il credito nei prossimi acquisti.</p><a href="{{ url('/') }}">Continua gli acquisti</a> @if(\Illuminate\Support\Facades\Schema::hasTable('f19_gift_cards'))<a href="{{ route('f19.gift.account') }}#riscatta">Riscatta Gift Card</a>@endif</div>
<div class="f19-wallet-kpis"><div>Totale accreditato<strong>{{ $euro($credits) }}</strong></div><div>Totale addebitato<strong>{{ $euro($debits) }}</strong></div></div>
<section class="user-card"><h2 class="user-card-title">Storico movimenti</h2>
@forelse($entries as $entry)
<div class="f19-wallet-entry"><span class="f19-wallet-icon"><i class="fas {{ $entry->amount_cents>0?'fa-arrow-down':'fa-arrow-up' }}" aria-hidden="true"></i></span><div><strong>{{ $entry->kind==='manual_add'?'Credito accreditato':($entry->kind==='manual_reverse'?'Storno credito':$entry->description) }}</strong>
@if($entry->order_number)<a class="d-block" href="{{ url('/order-detail/'.$entry->order_number) }}">Ordine #{{ $entry->order_number }}</a>@endif
<small>{{ \Illuminate\Support\Carbon::parse($entry->created_at)->format('d/m/Y H:i') }}</small></div>
<span class="{{ $entry->amount_cents>0?'f19-wallet-credit':'f19-wallet-debit' }}">{{ $entry->amount_cents>0?'+':'−' }} {{ $euro(abs($entry->amount_cents)) }}</span></div>
@empty<p class="text-muted">Non hai ancora movimenti di credito.</p>@endforelse
{{ $entries->links('pagination::bootstrap-5') }}
</section></div></div></div></div></main>
@endsection
