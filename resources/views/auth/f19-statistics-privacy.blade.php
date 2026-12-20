@extends('master')
@section('css')
<link rel="stylesheet" href="{{ asset('css/f19-account.css') }}">
@endsection
@section('content')
<main class="main"><div class="user-area fa19-area"><div class="container">
<header class="fa19-title"><h1>Privacy e statistiche</h1></header>
<div class="row"><div class="col-lg-3">@include('auth.settingsSideBar')</div><div class="col-lg-9">
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
<div class="user-wrapper">
<section class="user-card"><h2 class="user-card-title">Statistiche anonime</h2><p>Le misurazioni aggregate interne sono indipendenti dall’account e non contengono cronologie personali. {{ config('f19-analytics.enabled')?'Attive':'Non attive' }}.</p></section>
<section class="user-card"><h2 class="user-card-title">Statistiche personalizzate</h2>
<p>Facoltative. Se acconsenti, alcune consultazioni e ricerche relative a prodotti non sensibili possono essere associate al tuo account per migliorare il catalogo. Non conserviamo testo libero, dati sanitari o ricerche sui farmaci in questo storico.</p>
<p>Lo storico viene conservato per un massimo di 90 giorni; puoi revocare il consenso in qualsiasi momento. La revoca elimina lo storico individuale, senza incidere sugli ordini o sulle statistiche anonime. La scelta vale sul sito e sull’app.</p>
<p><strong>{{ $preference['enabled']?'Consenso attivo':'Consenso non attivo' }}</strong></p>
<form action="{{ url('/settings/statistics-privacy') }}" method="POST">
@csrf
<input type="hidden" name="version" value="{{ $preference['version'] }}">
@if($preference['enabled'])
<button type="submit" class="btn btn-outline-danger" name="enabled" value="0">Revoca consenso ed elimina storico</button>
@elseif($preference['available'])
<label class="d-flex align-items-start gap-2 mb-3"><input type="checkbox" required> <span>Acconsento espressamente alla raccolta di queste statistiche individuali per la finalità descritta.</span></label>
<button type="submit" class="fa19-save" name="enabled" value="1">Salva consenso</button>
@endif
</form>
@if(!$preference['enabled'])<form action="{{ url('/settings/statistics-privacy') }}" method="POST" class="mt-3">@csrf<input type="hidden" name="version" value="{{ $preference['version'] }}"><button type="submit" class="btn btn-outline-secondary" name="enabled" value="0">Elimina eventuale storico individuale precedente</button></form>@endif
<p class="mt-3"><a href="{{ url('/privacy-policy') }}">Leggi l’informativa privacy</a></p>
</section>
</div></div></div></div></div></main>
@endsection
