@extends('main')
@section('css')
<link rel="stylesheet" href="{{ asset('css/f19-admin-statistics.css') }}?v=1">
<link rel="stylesheet" href="{{ asset('css/f19-cart-operations.css') }}?v=2">
@endsection
@section('content')
@php
$money=fn($n)=>'€ '.number_format((float)$n,2,',','.');
$num=fn($n)=>number_format((float)$n,0,',','.');
@endphp
<section class="content-section f19-statistics f19-cart-ops">
    <div class="f19-stat-head">
        <div><h1>Carrelli clienti</h1><p>Carrelli attivi e gestione dei coupon manuali.</p></div>
        <a class="btn btn-outline-secondary" href="{{ url('/products/views') }}?tab=interest-carts">Torna alle statistiche</a>
    </div>
    <div class="f19-co-info"><strong>Accesso riservato · Carrelli e coupon</strong><span>Prodotti ancora presenti nei carrelli, aggiornati negli ultimi sette giorni. Nessuno storico nominativo aggiuntivo.</span></div>
    @if(session('f19_coupon_success'))<div class="alert alert-success" role="status">{{ session('f19_coupon_success') }}</div>@endif
    @if(session('f19_coupon_error'))<div class="alert alert-warning" role="alert">{{ session('f19_coupon_error') }}</div>@endif
    @if($errors->any())<div class="alert alert-warning" role="alert">{{ $errors->first() }}</div>@endif
    <form class="f19-stat-filter" method="post" action="{{ route('f19.cart-operations') }}">
        @csrf
        <div class="f19-stat-field f19-co-search"><label for="customer-name">Cerca cliente</label><input id="customer-name" name="search" class="form-control" type="search" placeholder="Nome o cognome" value="{{ $search }}" maxlength="120" autocomplete="off"></div>
        <div class="f19-stat-field"><label for="per-page">Righe</label><select name="per_page" id="per-page" class="form-select">@foreach([15,30,50] as $n)<option value="{{ $n }}" @selected($perPage===$n)>{{ $n }}</option>@endforeach</select></div>
        <button class="btn f19-stat-primary" type="submit" name="page" value="1">Cerca</button>
        <a class="btn btn-outline-secondary" href="{{ route('f19.cart-operations') }}">Azzera</a>
    </form>
    <article class="f19-stat-card f19-co-panel">
        <header class="f19-stat-card-head"><div><h2>{{ $search!==''?'Risultati della ricerca':'Carrelli attivi' }}</h2><p>{{ $num($carts->total()) }} carrelli · Valori merce ai prezzi attuali, prima dei coupon e della spedizione</p></div></header>
        @forelse($carts as $cart)
            @php($state = $cartCoupons[$cart->customer_id])
            <details class="f19-co-cart">
                <summary>
                    <div class="f19-co-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($cart->name??'',0,1).mb_substr($cart->surname??'',0,1)) }}</div>
                    <div class="f19-co-customer"><strong>{{ trim($cart->name.' '.$cart->surname) ?: 'Cliente' }}</strong><small>Ultima modifica: {{ \Illuminate\Support\Carbon::parse($cart->last_updated)->format('d/m/Y H:i') }}</small></div>
                    <div class="f19-co-quantity"><strong>{{ $num($cart->products) }} prodotti</strong><small>{{ $num($cart->units) }} pezzi</small></div>
                    <div class="f19-co-total"><strong>{{ $money($cart->estimated_total) }}</strong><small>Valore merce</small>
                        @if($state['coupons']->isNotEmpty())<span class="f19-co-coupon-badge">{{ $state['coupons']->pluck('name')->implode(', ') }}</span>
                        @elseif($state['unknown'])<span class="f19-co-coupon-badge">Coupon non riconosciuto</span>
                        @else<small>Nessun coupon</small>@endif
                    </div>
                    <span class="f19-co-chevron" aria-hidden="true"></span>
                </summary>
                <div class="f19-co-detail">
                    <div class="table-responsive"><table class="table f19-stat-table"><thead><tr><th>Prodotto</th><th class="text-end">Quantità</th><th class="text-end">Prezzo unitario</th><th class="text-end">Totale</th></tr></thead><tbody>
                    @foreach($items->get($cart->customer_id,collect()) as $item)
                    <tr><td><a class="f19-co-product-link" href="{{ route('f19.products.preview', $item->id) }}" target="_blank" rel="noopener noreferrer">{{ $item->name }} <span aria-hidden="true">↗</span></a><small class="f19-co-code">{{ $item->minsan ?: ($item->ean ?: '—') }}</small></td><td class="text-end">{{ $num($item->quantity) }}</td><td class="text-end">{{ $money($item->unit_price) }}</td><td class="text-end">{{ $money($item->line_total) }}</td></tr>
                    @endforeach
                    </tbody></table></div>
                    <div class="f19-co-coupon-panel">
                        <div>
                            <h3>Coupon del carrello</h3>
                            @forelse($state['coupons'] as $coupon)
                                <span class="f19-co-coupon-current">{{ $coupon->name }} · {{ $coupon->doctor_id ? 'Medico' : ($coupon->fixDiscount > 0 ? $money($coupon->fixDiscount) : number_format((float)$coupon->percentage, 2, ',', '.').'%') }}</span>
                                @if(!$coupon->active || !empty($coupon->archived_at))<small>Non attivo</small>@endif
                            @empty<span class="text-muted">{{ $state['unknown'] ? 'Coupon non riconosciuto' : 'Nessun coupon applicato' }}</span>
                            @endforelse
                            @if($state['estimate'] !== null)
                                <small>Sconto indicativo: {{ $money($state['estimate']) }} · Merce dopo coupon: {{ $money($state['net']) }}</small>
                            @endif
                        </div>
                        @if($state['reason'])
                            <div class="f19-co-coupon-warning">{{ $state['reason'] }}</div>
                        @elseif($couponOptions->isNotEmpty())
                            <form method="post" action="{{ route('f19.cart-operations.coupon') }}" class="f19-co-coupon-form">
                                @csrf
                                <input type="hidden" name="customer_id" value="{{ $cart->customer_id }}">
                                <input type="hidden" name="snapshot" value="{{ $state['snapshot'] }}">
                                <label for="coupon-{{ $cart->customer_id }}">Seleziona coupon manuale</label>
                                <div class="f19-co-coupon-row">
                                    <select class="form-select" name="coupon_id" id="coupon-{{ $cart->customer_id }}" required>
                                        <option value="">Scegli un coupon</option>
                                        @foreach($couponOptions as $option)
                                            <option value="{{ $option->id }}" @disabled($state['coupons']->count() === 1 && (int)$state['coupons']->first()->id === (int)$option->id)>{{ $option->name }} — {{ $option->fixDiscount > 0 ? $money($option->fixDiscount) : number_format((float)$option->percentage, 2, ',', '.').'%' }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="btn f19-stat-primary">{{ $state['coupons']->isEmpty() ? 'Aggiungi coupon' : 'Cambia coupon' }}</button>
                                </div>
                                <label class="f19-co-confirm"><input type="checkbox" name="confirm" value="1" required> Confermo che il cliente non sta effettuando un pagamento.</label>
                            </form>
                        @else
                            <small>Nessun coupon manuale disponibile.</small>
                        @endif
                    </div>
                    <div class="f19-co-actions"><a class="btn btn-outline-secondary btn-sm" href="{{ url('/users/'.$cart->customer_id) }}">Apri scheda cliente</a></div>
                </div>
            </details>
        @empty
            <p class="f19-stat-empty">{{ $search!==''?'Nessun carrello corrispondente alla ricerca.':'Non ci sono carrelli attivi.' }}</p>
        @endforelse
        @if($carts->total()>0)
            <form method="post" action="{{ route('f19.cart-operations') }}" class="f19-co-pagination">
                @csrf
                <input type="hidden" name="search" value="{{ $search }}">
                <input type="hidden" name="per_page" value="{{ $perPage }}">
                <small>Da {{ $carts->firstItem() }} a {{ $carts->lastItem() }} di {{ $num($carts->total()) }}</small>
                <div class="f19-co-page-buttons">
                    <button class="btn btn-outline-secondary btn-sm" name="page" value="{{ max(1,$carts->currentPage()-1) }}" @disabled($carts->onFirstPage())>Precedente</button>
                    <span>{{ $carts->currentPage() }} / {{ $carts->lastPage() }}</span>
                    <button class="btn btn-outline-secondary btn-sm" name="page" value="{{ $carts->currentPage()+1 }}" @disabled(!$carts->hasMorePages())>Successiva</button>
                </div>
            </form>
        @endif
    </article>
    <p class="f19-stat-note">Il valore merce è indicativo: include il prezzo di catalogo in promozione, se presente, ma non coupon, costi di consegna o variazioni successive. Non è il totale definitivo del checkout. I dati si aggiornano a ogni caricamento.</p>
</section>
@endsection
