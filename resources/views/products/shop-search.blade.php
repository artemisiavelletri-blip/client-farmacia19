@extends('master')

@section('css')
<link rel="stylesheet" href="{{ asset('css/f19-offers-news.css') }}">
<link rel="stylesheet" href="{{ asset('css/f19-page-nav.css') }}?v=3">
<link rel="stylesheet" href="{{ asset('css/f19-search-results.css') }}?v=1">
@endsection

@section('content')
@php
    $typed = request()->query('search', '');
    $typed = is_string($typed) ? trim(mb_substr($typed, 0, 160)) : '';
    $brandFiltered = is_scalar(request()->query('brand')) && filled(request()->query('brand'));
    $context = array_values(array_filter([$type_message ?? null, $category ?? null, $tag ?? null, $brandFiltered ? ($search ?? null) : null]));
    $heading = $typed !== '' ? 'Risultati per “'.$typed.'”' : (implode(' · ', $context) ?: (($search ?? '') ?: 'Risultati di ricerca'));
    $retainedFilters = [];
    foreach (['category','brand','tag'] as $key) {
        $filter = request()->query($key);
        if (is_scalar($filter) && filled($filter)) $retainedFilters[$key] = $filter;
    }
@endphp
<main class="main">
    <div class="shop-area f19-catalog f19-search-results">
        <div class="container">
            <section class="f19-search-heading" aria-labelledby="f19-search-title">
                <div class="f19-search-heading-copy">
                    <div class="site-heading-inline"><h1 id="f19-search-title" class="site-title">{{ $heading }}</h1></div>
                    @if($typed !== '' && count($context))
                        <p class="f19-search-context">{{ implode(' · ', $context) }}</p>
                    @endif
                    <p class="f19-search-count">{{ number_format((int)$products->total(), 0, ',', '.') }} {{ (int)$products->total() === 1 ? 'prodotto trovato' : 'prodotti trovati' }}</p>
                </div>
                <form method="GET" action="{{ url()->current() }}" class="f19-search-refine" role="search" aria-label="Cerca nei risultati">
                    @foreach($retainedFilters as $key=>$filter)
                        <input type="hidden" name="{{ $key }}" value="{{ $filter }}">
                    @endforeach
                    <label class="visually-hidden" for="f19-result-query">Cerca prodotto</label>
                    <div class="f19-search-input">
                        <input id="f19-result-query" name="search" type="search" maxlength="160" placeholder="Cerca un prodotto..." value="{{ $typed }}">
                        <button type="submit" aria-label="Cerca prodotto"><i class="far fa-search" aria-hidden="true"></i></button>
                    </div>
                </form>
            </section>

            @if($products->isEmpty())
                <div class="f19-search-empty" role="status">
                    <span class="f19-search-empty-icon"><i class="far fa-search" aria-hidden="true"></i></span>
                    <h2>Nessun prodotto trovato</h2>
                    <p>Prova a cercare un altro nome o codice prodotto.</p>
                    @if(count($retainedFilters))
                        <a class="f19-search-clear" href="{{ route('shop_search', $typed !== '' ? ['search'=>$typed] : []) }}">Cerca in tutto il catalogo</a>
                    @endif
                </div>
            @else
                <div id="products-wrapper">
                    @include('products.partials', ['products' => $products])
                </div>
            @endif

            @include('products.f19-pagination', ['products' => $products])
        </div>
    </div>
</main>
@endsection

@section('js')
<script>
(function(){
    // Same product partial and responsive grid already used by the catalog.
    // No requests, search logic, sorting or analytics are changed.
    const cards=[...document.querySelectorAll('.f19-search-results #products-wrapper .product-item')];
    if (!cards.length) return;
    let cells=cards, grid=cards[0].parentElement;
    if ([...grid.classList].some(n=>n==='col'||n.startsWith('col-')) || !cards.every(c=>c.parentElement===grid)) {
        cells=cards.map(c=>c.parentElement);
        grid=cells[0].parentElement;
        if(!grid||!cells.every(c=>c.parentElement===grid))return;
    }
    grid.classList.add('f19-result-grid');
    cells.forEach(c=>c.classList.add('f19-result-cell'));
})();
</script>
@endsection
