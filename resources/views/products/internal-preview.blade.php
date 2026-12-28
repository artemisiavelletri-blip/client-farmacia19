@extends('main')
@section('css')
<link rel="stylesheet" href="{{ asset('css/f19-product-preview.css') }}?v=1">
@endsection
@section('content')
@php
$money = fn($v) => '€ '.number_format((float)$v, 2, ',', '.');
$hasDiscount = $product->discountPrice > 0 && $product->discountPrice < $product->price;
@endphp
<section class="content-section f19-product-preview">
    <header class="f19-pp-head">
        <div><a class="f19-pp-back" href="{{ url('/products/lists') }}">← Prodotti</a><h1>Scheda prodotto</h1><p>Anteprima interna · Non genera consultazioni del catalogo.</p></div>
        <div class="f19-pp-buttons">
            @if($publicUrl)<a class="btn btn-outline-secondary" target="_blank" rel="noopener noreferrer" href="{{ $publicUrl }}">Apri sito pubblico ↗</a>@endif
            <a class="btn btn-primary" href="{{ url('/products/editProduct/'.$product->id) }}">Modifica prodotto</a>
        </div>
    </header>
    <div class="f19-pp-grid">
        <div class="f19-pp-photo">
            @if(!empty($product->image))
                <img src="{{ asset('storage/'.$product->image) }}" alt="{{ $product->name }}" onerror="this.onerror=null;this.src='{{ asset('/storage-admin/products/file-non-disponibile.jpg') }}'">
            @else
                <div class="f19-pp-placeholder">Foto non disponibile</div>
            @endif
        </div>
        <div class="f19-pp-card">
            <div class="f19-pp-tags"><span class="f19-pp-badge">{{ $product->hidden ? 'Nascosto' : 'Pubblicato' }}</span><span class="f19-pp-badge {{ $product->stock > 0 ? '' : 'f19-pp-negative' }}">{{ $product->stock > 0 ? 'Disponibile' : 'Non disponibile' }}</span></div>
            <div class="f19-pp-brand">{{ $brand ?: 'Brand non indicato' }}</div>
            <h2>{{ $product->name }}</h2>
            <div class="f19-pp-price">
                @if($hasDiscount)<del>{{ $money($product->price) }}</del>@endif
                <strong>{{ $money($product->discountPrice > 0 ? $product->discountPrice : $product->price) }}</strong>
            </div>
            <div class="f19-pp-metrics">
                <div><small>Giacenza</small><strong>{{ $product->stock ?? '—' }}</strong></div>
                <div><small>Giacenza Wingesfar</small><strong>{{ $product->stockWingesfar ?? $product->stock_wingesfar ?? '—' }}</strong></div>
                <div><small>Costo unitario</small><strong>{{ isset($product->unit_cost) ? $money($product->unit_cost) : '—' }}</strong></div>
            </div>
            <dl class="f19-pp-data">
                <div><dt>Minsan</dt><dd>{{ $product->minsan ?: '—' }}</dd></div>
                <div><dt>EAN</dt><dd>{{ $product->ean ?: '—' }}</dd></div>
                <div><dt>Categoria</dt><dd>{{ $category ?: '—' }}</dd></div>
                <div><dt>Sottocategoria</dt><dd>{{ $subcategory ?: '—' }}</dd></div>
            </dl>
        </div>
    </div>
    <article class="f19-pp-card f19-pp-description"><h2>Descrizione prodotto</h2><div>{{ trim($description) !== '' ? trim($description) : 'Nessuna descrizione disponibile.' }}</div></article>
</section>
@endsection
