@extends('master')
@section('css')
@include('gift-cards.style')
<meta name="referrer" content="no-referrer">
@endsection
@section('content')
<main class="gc-page"><div class="container"><section class="gc-card mx-auto" style="max-width:650px">
@if(in_array($g->status,['paid','redeemed'],true))
<div style="color:#008e83;font-size:42px"><i class="far fa-check-circle" aria-hidden="true"></i></div><h1>Gift Card acquistata</h1>
<p>Pagamento confermato. La Gift Card verrà inviata alla data prevista.</p>
@elseif($g->status==='failed')<h1>Pagamento rifiutato</h1><p>Nexi ha restituito un esito negativo. Prima di riprovare, verifica che non sia presente un addebito.</p>@if(\App\Services\F19GiftCards::visible())<p><a href="{{ route('f19.gift.index') }}">Torna alle Gift Card</a></p>@endif
@elseif($g->status==='cancelled')<h1>Gift Card annullata</h1>
@elseif($g->status==='refund_hold')<h1>Gift Card in verifica</h1><p>Contatta l'assistenza per informazioni.</p>
@else<h1>Pagamento in verifica</h1><p>Il pagamento non è ancora stato confermato. Non effettuare un nuovo acquisto prima di aver verificato l'esito.</p>
@if($g->method==='paypal')<form method="post" action="{{ route('f19.gift.verify',$g->reference) }}">@csrf<button class="gc-btn">Verifica / continua PayPal</button></form>@endif
@endif
<div class="gc-line mt-3"><span>Importo</span><strong>{{ \App\Services\F19GiftCards::money($g->amount_cents) }}</strong></div>
<p class="gc-note">Riferimento: {{ $g->reference }}</p><a href="{{ url('/') }}">Torna alla home</a>
</section></div></main>
@endsection
