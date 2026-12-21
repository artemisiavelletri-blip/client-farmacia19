@extends('master')
@section('css')
<link rel="stylesheet" href="{{ asset('css/f19-offers-news.css') }}">
<link rel="stylesheet" href="{{ asset('css/f19-page-nav.css') }}">
@endsection
@section('content')
<main class="main">
    <div @class(['shop-area f19-catalog', 'f19-news' => !$offers])>
        <div class="container">
            <div class="f19-offers-heading">
                <div class="site-heading-inline"><h2 class="site-title">{{ $offers ? 'Prodotti in promozione' : 'Novità' }}</h2></div>
                <p>{{ $offers ? 'Scopri le offerte disponibili' : 'Scopri gli ultimi arrivi' }}</p>
            </div>
            <form method="GET" action="{{ url()->current() }}" class="f19-offers-form" id="f19-offers-form">
                @if($offers)<input type="hidden" name="min_discount" id="f19-min-discount" value="{{ $minDiscount }}">@endif
                <div class="f19-offers-fields">
                    <label class="f19-offers-field"><span>Categoria</span>
                        <select name="category" id="f19-offers-category"><option value="">Tutte le categorie</option>
                            @foreach($categories as $c)<option value="{{ $c->token }}" @selected($categoryToken === $c->token)>{{ $c->name }}</option>@endforeach
                        </select>
                    </label>
                    <div class="f19-offers-field f19-offers-field-search"><label for="f19-offers-search">Cerca prodotto</label>
                        <div class="f19-offers-search"><input type="search" name="search" id="f19-offers-search" value="{{ $search }}" maxlength="160" placeholder="Cerca un prodotto...">
                            <button type="submit" aria-label="Cerca"><i class="far fa-search" aria-hidden="true"></i></button>
                        </div>
                    </div>
                    <label class="f19-offers-field"><span>Ordina per</span>
                        <select name="sort" id="f19-offers-sort">
                            @if($offers)<option value="discount_desc" @selected($sort === 'discount_desc')>Sconto maggiore</option>@endif
                            <option value="newest" @selected($sort === 'newest')>Più recenti</option>
                            <option value="price_asc" @selected($sort === 'price_asc')>Prezzo crescente</option>
                            <option value="price_desc" @selected($sort === 'price_desc')>Prezzo decrescente</option>
                            <option value="name_asc" @selected($sort === 'name_asc')>Nome A–Z</option>
                        </select>
                    </label>
                </div>
                <div class="f19-offers-bottom">
                    @if($offers)
                        <div class="f19-offers-chips" aria-label="Sconto minimo">
                            @foreach([0,20,30,50] as $percent)
                                <button type="button" @class(['f19-offers-chip', 'is-active' => $minDiscount === $percent]) data-percent="{{ $percent }}" aria-pressed="{{ $minDiscount === $percent ? 'true' : 'false' }}">{{ $percent ? 'Da '.$percent.'% di sconto' : 'Tutte le offerte' }}</button>
                            @endforeach
                        </div>
                    @else
                        <label class="f19-offers-available"><input type="checkbox" name="available" value="1" @checked($available)> Solo disponibili</label>
                    @endif
                    <a class="f19-offers-reset" href="{{ url()->current() }}">Azzera filtri</a>
                </div>
            </form>
            <p class="f19-offers-count">{{ number_format($products->total(), 0, ',', '.') }} {{ $products->total() === 1 ? 'prodotto' : 'prodotti' }}</p>
            @if($products->isEmpty())
                <div class="f19-offers-empty">Nessun prodotto trovato. Prova a modificare i filtri.</div>
            @else
                <div id="products-wrapper">@include('products.partials', ['products' => $products])</div>
            @endif
            @include('products.f19-pagination', ['products' => $products])
        </div>
    </div>
</main>
@endsection
@section('js')
<script>
(function(){
    const form=document.getElementById('f19-offers-form');
    form.querySelectorAll('select,input[type=checkbox]').forEach(el=>el.addEventListener('change',()=>form.requestSubmit()));
    form.querySelectorAll('[data-percent]').forEach(el=>el.addEventListener('click',()=>{document.getElementById('f19-min-discount').value=el.dataset.percent;form.requestSubmit();}));
    const cards=[...document.querySelectorAll('#products-wrapper .product-item')];
    if (!cards.length) return;
    let cells=cards, grid=cards[0].parentElement;
    if ([...grid.classList].some(n=>n==='col'||n.startsWith('col-')) || !cards.every(c=>c.parentElement===grid)) {cells=cards.map(c=>c.parentElement);grid=cells[0].parentElement;if(!grid||!cells.every(c=>c.parentElement===grid))return;}
    grid.classList.add('f19-result-grid');cells.forEach(c=>c.classList.add('f19-result-cell'));
})();
</script>
@endsection
