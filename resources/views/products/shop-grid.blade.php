@extends('master')

@section('css')
<link rel="stylesheet" href="{{ asset('css/f19-page-nav.css') }}">
<style>
.f19-catalog {
    --f19-ink:#07364c;
    --f19-teal:#00857b;
    --f19-muted:#526473;
    --f19-border:#dce5e9;
    background:#f4f6f8;
    padding:30px 0 55px;
}
.f19-catalog .f19-breadcrumb {display:flex;gap:8px;align-items:center;color:var(--f19-muted);font-size:13px;margin:0 0 9px;flex-wrap:wrap}
.f19-catalog .f19-breadcrumb a {color:var(--f19-teal)}
.f19-catalog .site-heading-inline {margin-bottom:20px}
.f19-catalog-layout {display:grid;grid-template-columns:minmax(230px,1fr) minmax(0,3.35fr);gap:22px;align-items:start}
.f19-catalog-main {min-width:0}
.f19-catalog-sidebar {min-width:0}
.f19-filter-panel {background:#fff;border:1px solid var(--f19-border);border-radius:12px;padding:14px}
.f19-filter-header {display:flex;align-items:center;justify-content:space-between;gap:8px;padding:1px 0 12px;border-bottom:1px solid var(--f19-border)}
.f19-filter-header h2 {margin:0;color:var(--f19-ink);font-size:18px;font-weight:700}
.f19-catalog .f19-reset {padding:4px 0;border:0;background:transparent;color:var(--f19-teal);font-weight:650;font-size:12px;white-space:nowrap;cursor:pointer}
.f19-catalog .f19-reset:hover {text-decoration:underline}
.f19-filter-close,.f19-filter-toggle,.f19-filter-footer,.f19-filter-backdrop {display:none}
.f19-filter-group {border-bottom:1px solid var(--f19-border);padding:11px 0}
.f19-filter-group:last-of-type {border-bottom:0;padding-bottom:0}
.f19-filter-group summary {display:flex;align-items:center;justify-content:space-between;gap:10px;list-style:none;cursor:pointer;color:var(--f19-ink);font-size:14px;font-weight:700}
.f19-filter-group summary::-webkit-details-marker {display:none}
.f19-filter-group summary::after {content:"";width:8px;height:8px;border-right:1.5px solid currentColor;border-bottom:1.5px solid currentColor;transform:rotate(45deg);margin-right:3px}
.f19-filter-group[open] summary::after {transform:rotate(225deg)}
.f19-filter-body {padding-top:10px}
.f19-filter-input,.f19-catalog select {display:block;width:100%;min-width:0;min-height:40px;padding:8px 10px;border:1px solid #cddbe0;border-radius:7px;background:#fff;color:var(--f19-ink);font-size:13px;line-height:1.4}
.f19-filter-input:focus,.f19-catalog select:focus {border-color:var(--f19-teal);outline:2px solid #c3e9e3;outline-offset:1px}
.f19-filter-search {display:flex;gap:6px;align-items:center}
/* Uniforma i campi dei filtri e impedisce lo sconfinamento anche con il CSS del template. */
.f19-catalog .f19-filter-panel,
.f19-catalog .f19-filter-group,
.f19-catalog .f19-filter-body {box-sizing:border-box;min-width:0;max-width:100%}
.f19-catalog .f19-filter-panel input.f19-filter-input {display:block !important;box-sizing:border-box !important;width:100% !important;min-width:0 !important;max-width:100% !important;height:40px !important;min-height:40px !important;padding:8px 10px !important;border:1px solid #cddbe0;border-radius:7px;background:#fff;color:var(--f19-ink);font-size:13px !important;line-height:1.4;float:none;position:static}
.f19-catalog .f19-filter-panel input.f19-brand-search {margin:0 0 8px !important}
.f19-catalog .f19-filter-search {width:100%;min-width:0;box-sizing:border-box}
.f19-catalog .f19-filter-search input.f19-filter-input {flex:1 1 0% !important;width:0 !important;margin:0 !important}
.f19-catalog .f19-filter-search button {box-sizing:border-box;width:38px;max-width:38px;padding:0}
.f19-filter-search button {flex:0 0 38px;min-height:40px;display:grid;place-items:center;background:var(--f19-teal);color:#fff;border:0;border-radius:7px;cursor:pointer}
.f19-filter-scroll {max-height:230px;overflow:auto;overscroll-behavior:contain;scrollbar-width:thin;scrollbar-color:#b8cbd0 transparent;padding-right:3px}
.f19-filter-scroll ul {list-style:none;padding:0;margin:0}
.f19-sub-category {display:flex;align-items:flex-start;justify-content:space-between;gap:7px;width:100%;background:transparent;border:0;border-radius:6px;padding:7px 6px;color:var(--f19-ink);font-size:13px;text-align:left;line-height:1.35;cursor:pointer}
.f19-sub-category > span:first-child {min-width:0;overflow-wrap:anywhere}
.f19-sub-category > span:last-child {color:var(--f19-muted);font-size:12px;flex:none}
.f19-sub-category:hover,.f19-sub-category.active {background:#e5f6f3;color:#006e66;font-weight:650}
.f19-brand-search {margin-bottom:8px}
.f19-filter-check {display:flex;align-items:flex-start;gap:8px;margin:0;padding:6px 3px;color:var(--f19-ink);line-height:1.4;font-size:13px;cursor:pointer}
.f19-filter-check[hidden] {display:none}
.f19-filter-check input {flex:none;margin:2px 0 0;width:16px;height:16px;accent-color:var(--f19-teal)}
.f19-filter-check span {flex:1;min-width:0;overflow-wrap:anywhere}
.f19-filter-check small {color:var(--f19-muted);font-size:12px}
.f19-filter-empty {font-size:12px;color:var(--f19-muted);margin:7px 0}
.f19-catalog #f19-price-form {width:100%;min-width:0;box-sizing:border-box}
.f19-catalog #f19-price-form .f19-price-fields {display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;width:100%;min-width:0;box-sizing:border-box}
.f19-catalog #f19-price-form .f19-price-fields label {font-size:12px;color:var(--f19-muted);display:block;width:100%;min-width:0;max-width:100%;margin:0 !important;padding:0;box-sizing:border-box}
.f19-catalog #f19-price-form .f19-price-fields input[type=number] {display:block;width:100% !important;min-width:0 !important;max-width:100% !important;box-sizing:border-box !important;float:none;margin:4px 0 0 !important;height:40px !important;min-height:40px !important;padding:8px 10px !important;font-size:13px;line-height:1.4}
.f19-catalog #f19-price-form .f19-apply {box-sizing:border-box;max-width:100%}
.f19-catalog .f19-apply {display:flex;align-items:center;justify-content:center;min-height:36px;width:100%;margin-top:8px;border:1px solid var(--f19-teal);border-radius:7px;background:#fff;color:var(--f19-teal);font-size:13px;font-weight:650;cursor:pointer}
.f19-catalog .f19-apply:hover {background:#e6f7f4}
.f19-shipping-mini {display:flex;gap:10px;align-items:center;padding:13px;margin-top:12px;background:#eaf7f5;border:1px solid #d5ece8;border-radius:10px;color:var(--f19-ink);font-size:12px;line-height:1.4}
.f19-shipping-mini i {flex:none;font-size:24px;color:var(--f19-teal)}
.f19-shipping-mini strong {display:block;font-size:13px}
.f19-catalog-toolbar {display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:12px;flex-wrap:wrap}
.f19-catalog-total {font-size:14px;color:var(--f19-ink);font-weight:650;margin:0}
.f19-catalog-sort {display:flex;align-items:center;gap:8px;margin:0;color:var(--f19-muted);font-size:12px;margin-left:auto}
.f19-catalog-sort select {width:auto;max-width:180px}
.f19-view-toggle {display:flex;gap:4px}
.f19-view-toggle button {width:38px;height:38px;border:1px solid var(--f19-border);border-radius:7px;background:#fff;color:var(--f19-muted);display:grid;place-items:center;cursor:pointer}
.f19-view-toggle button[aria-pressed=true] {border-color:var(--f19-teal);background:#e5f6f3;color:var(--f19-teal)}
.f19-catalog button:focus-visible,.f19-catalog a:focus-visible,.f19-catalog summary:focus-visible {outline:2px solid var(--f19-teal);outline-offset:2px}
.f19-catalog #products-wrapper {min-width:0;width:100%;transition:opacity .15s ease}
.f19-catalog #products-wrapper[aria-busy=true] {opacity:.55}
.f19-catalog .f19-result-grid,
.f19-catalog #products-wrapper .row:has(> div > .product-item) {display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin:0}
.f19-catalog .f19-result-grid > .f19-result-cell,
.f19-catalog #products-wrapper .row:has(> div > .product-item) > div:has(> .product-item) {width:auto;max-width:none;min-width:0;flex:none;padding:0;margin:0}
.f19-catalog .f19-result-grid > :not(.f19-result-cell) {grid-column:1/-1}
.f19-catalog #products-wrapper .product-item {display:flex;flex-direction:column;height:100%;margin:0;border:1px solid var(--f19-border);border-radius:11px;background:#fff;box-shadow:none;padding:11px;min-width:0;overflow:hidden}
/* Schede neutre: disattiva le decorazioni del template, anche al passaggio del mouse. */
.f19-catalog #products-wrapper .product-item,
.f19-catalog #products-wrapper .product-item:hover,
.f19-catalog #products-wrapper .product-item:focus-within {background:#fff !important;background-image:none !important}
.f19-catalog #products-wrapper .product-item::before,
.f19-catalog #products-wrapper .product-item::after,
.f19-catalog #products-wrapper .product-content::before,
.f19-catalog #products-wrapper .product-content::after {content:none !important;display:none !important}
.f19-catalog #products-wrapper .product-content {background:transparent !important;background-image:none !important}
.f19-catalog #products-wrapper .product-img {position:relative;display:flex;align-items:center;justify-content:center;min-width:0;aspect-ratio:1.55;padding:7px;margin:0 0 8px;background:#fff}
.f19-catalog #products-wrapper .product-img a {display:flex;align-items:center;justify-content:center;width:100%;height:100%;min-width:0}
.f19-catalog #products-wrapper .product-img img {width:100%;height:100%;max-height:170px;object-fit:contain}
.f19-catalog #products-wrapper .product-content {display:flex;flex:1 1 auto;flex-direction:column;padding:0;min-width:0}
.f19-catalog #products-wrapper .product-title {font-size:14px;font-weight:650;line-height:1.35;margin:0 0 7px;min-height:2.7em;overflow-wrap:anywhere}
.f19-catalog #products-wrapper .product-title a {color:var(--f19-ink)}
.f19-catalog #products-wrapper .product-bottom {margin-top:auto;margin-bottom:8px}
.f19-catalog #products-wrapper .product-price {display:flex;align-items:baseline;gap:6px;flex-wrap:wrap}
.f19-catalog #products-wrapper .product-price span {font-size:17px;font-weight:750;color:var(--f19-teal)}
.f19-catalog #products-wrapper .product-price .strike,.f19-catalog #products-wrapper .product-price del {color:#78858c;font-size:12px;text-decoration:line-through}
.f19-catalog #products-wrapper .shop-single-action {margin-top:auto}
.f19-catalog #products-wrapper .shop-single-btn .theme-btn,
.f19-catalog #products-wrapper .product-content a.theme-btn {display:flex;width:100%;min-height:36px;align-items:center;justify-content:center;text-align:center;padding:7px 8px;border-radius:7px;background:var(--f19-teal);color:white;line-height:1.3;font-size:13px;font-weight:650}
.f19-catalog #products-wrapper .type.discount {position:absolute;top:3px;right:3px;left:auto;z-index:1;background:#e78b00;color:#fff;border-radius:12px;padding:3px 8px;font-size:11px;font-weight:700;line-height:1.4}
.f19-catalog #products-wrapper .pagination {display:flex;justify-content:center;gap:4px;flex-wrap:wrap;margin:20px 0 0}
.f19-catalog #products-wrapper .pagination .page-link {display:flex;align-items:center;justify-content:center;min-width:34px;min-height:34px;border-radius:50%;border:1px solid var(--f19-border);background:#fff;color:var(--f19-ink);font-size:12px;padding:6px;margin:0}
.f19-catalog #products-wrapper .pagination .active .page-link {background:var(--f19-teal);border-color:var(--f19-teal);color:#fff}
.f19-catalog.f19-list-mode .f19-result-grid,
.f19-catalog.f19-list-mode #products-wrapper .row:has(> div > .product-item) {grid-template-columns:1fr}
.f19-catalog.f19-list-mode #products-wrapper .product-item {flex-direction:row;align-items:center;gap:14px}
.f19-catalog.f19-list-mode #products-wrapper .product-img {flex:0 0 32%;margin:0;max-width:180px}
.f19-catalog.f19-list-mode #products-wrapper .product-title {min-height:0}
@media(min-width:1200px){.f19-catalog .f19-filter-panel{padding:16px}}
@media(max-width:991.98px){
 .f19-catalog {padding:20px 0 35px}
 .f19-catalog-layout {display:block}
 .f19-catalog-sidebar {display:none;position:fixed;inset:0 auto 0 0;width:min(88vw,360px);height:100%;z-index:1201;overflow:auto;background:white;box-shadow:0 8px 40px rgba(0,0,0,.2)}
 .f19-catalog-sidebar.is-open {display:block}
 .f19-filter-panel {border:0;border-radius:0;padding:16px;min-height:100%}
 .f19-filter-header {position:sticky;top:0;z-index:1;background:#fff;padding-top:8px}
 .f19-filter-close {display:grid;place-items:center;min-width:34px;height:34px;border:1px solid var(--f19-border);background:#fff;border-radius:7px;color:var(--f19-ink);font-size:23px}
 .f19-filter-toggle {display:inline-flex;align-items:center;gap:6px;min-height:40px;border:1px solid var(--f19-teal);color:var(--f19-teal);border-radius:7px;background:#fff;padding:6px 10px;font-size:13px;font-weight:650}
 .f19-filter-footer {display:block;position:sticky;bottom:0;padding:10px 0;background:#fff}
 .f19-filter-footer button {display:block;width:100%;min-height:44px;background:var(--f19-teal);color:white;border:0;border-radius:7px;font-weight:700}
 .f19-filter-backdrop.is-open {display:block;position:fixed;inset:0;background:rgba(7,54,76,.45);z-index:1200;border:0}
 body.f19-catalog-drawer-open {overflow:hidden}
 .f19-shipping-mini {display:none}
}
@media(max-width:575.98px){
 .f19-catalog-layout{min-width:0}
 .f19-catalog-toolbar {gap:6px}
 .f19-catalog-total{flex-basis:100%}
 .f19-catalog-sort {gap:4px;margin-left:auto}
 .f19-catalog-sort select {max-width:138px;font-size:12px;min-height:40px}
 .f19-catalog-sort > span {display:none}
 .f19-view-toggle{display:none}
 .f19-catalog .f19-result-grid,.f19-catalog #products-wrapper .row:has(> div > .product-item){grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}
 .f19-catalog #products-wrapper .product-item {padding:8px;border-radius:9px}
 .f19-catalog #products-wrapper .product-img {aspect-ratio:1.32;padding:2px}
 .f19-catalog #products-wrapper .product-title {font-size:13px;min-height:2.7em}
 .f19-catalog #products-wrapper .product-price span{font-size:16px}
 .f19-catalog #products-wrapper .product-content a.theme-btn,.f19-catalog #products-wrapper .shop-single-btn .theme-btn{font-size:12px;padding:7px 4px;min-height:37px}
 .f19-catalog.f19-list-mode .f19-result-grid,.f19-catalog.f19-list-mode #products-wrapper .row:has(> div > .product-item){grid-template-columns:repeat(2,minmax(0,1fr))}
 .f19-catalog.f19-list-mode #products-wrapper .product-item{flex-direction:column;align-items:stretch;gap:0}
 .f19-catalog.f19-list-mode #products-wrapper .product-img{flex:auto;max-width:none;margin-bottom:8px}
}
@media(prefers-reduced-motion:reduce){.f19-catalog #products-wrapper{transition:none}}
</style>
@endsection

@section('content')
<main class="main">
    <div class="shop-area f19-catalog" id="f19-catalog">
        <div class="container">
            <nav class="f19-breadcrumb" aria-label="Percorso"><a href="/">Home</a><span aria-hidden="true">/</span><span aria-current="page">{{ $category->name }}</span></nav>
            <div class="site-heading-inline"><h2 class="site-title">{{ $category->name }}</h2></div>
            <div class="f19-catalog-layout">
                <button type="button" class="f19-filter-backdrop" id="f19-filter-backdrop" tabindex="-1" aria-hidden="true"></button>
                <aside class="f19-catalog-sidebar" id="f19-filter-panel" aria-label="Filtri catalogo">
                    <div class="f19-filter-panel">
                        <div class="f19-filter-header">
                            <h2>Filtri</h2>
                            <button type="button" id="reset-filters" class="f19-reset">Azzera filtri</button>
                            <button type="button" id="f19-filter-close" class="f19-filter-close" aria-label="Chiudi filtri">×</button>
                        </div>
                        <details class="f19-filter-group" open>
                            <summary>Cerca prodotto</summary>
                            <div class="f19-filter-body">
                                <form class="f19-filter-search" id="f19-product-search">
                                    <input type="search" class="f19-filter-input" id="search" placeholder="Cerca prodotto" aria-label="Cerca nella categoria" value="{{ $search ?? '' }}">
                                    <button type="submit" aria-label="Cerca"><i class="far fa-search" aria-hidden="true"></i></button>
                                </form>
                            </div>
                        </details>
                        <details class="f19-filter-group" open>
                            <summary>Sottocategorie</summary>
                            <div class="f19-filter-body f19-filter-scroll">
                                <ul>
                                    <li><button type="button" data-id="0" @class(['f19-sub-category', 'active' => (int) request('sub_category', 0) === 0]) aria-pressed="{{ (int) request('sub_category',0) === 0 ? 'true' : 'false' }}"><span>Tutte</span><span>({{ $categoryProductCount ?? $products->total() }})</span></button></li>
                                    @foreach($subcategory as $sub)
                                        <li><button type="button" data-id="{{ $sub->id }}" @class(['f19-sub-category', 'active' => (int) request('sub_category', 0) === (int) $sub->id]) aria-pressed="{{ (int) request('sub_category',0) === (int) $sub->id ? 'true' : 'false' }}"><span>{{ $sub->name }}</span><span>({{ $subcategoryCounts->get($sub->id, 0) }})</span></button></li>
                                    @endforeach
                                </ul>
                            </div>
                        </details>
                        <details class="f19-filter-group" @if(request()->filled('min_price') || request()->filled('max_price')) open @endif>
                            <summary>Prezzo</summary>
                            <form class="f19-filter-body" id="f19-price-form">
                                <div class="f19-price-fields">
                                    <label>Da €<input type="number" id="f19-min-price" class="f19-filter-input" min="0" max="999999" step=".01" inputmode="decimal" placeholder="0,00" value="{{ is_scalar(request('min_price')) ? request('min_price') : '' }}"></label>
                                    <label>A €<input type="number" id="f19-max-price" class="f19-filter-input" min="0" max="999999" step=".01" inputmode="decimal" placeholder="Max" value="{{ is_scalar(request('max_price')) ? request('max_price') : '' }}"></label>
                                </div>
                                <button type="submit" class="f19-apply">Applica</button>
                            </form>
                        </details>
                        <details class="f19-filter-group" open>
                            <summary>Marchi</summary>
                            <div class="f19-filter-body">
                                <input type="search" class="f19-filter-input f19-brand-search" id="f19-brand-search" placeholder="Cerca un marchio" aria-label="Cerca nella lista dei marchi">
                                <div class="f19-filter-scroll" id="f19-brand-list">
                                    @foreach($categoryBrands as $brand)
                                        <label class="f19-filter-check f19-brand-row"><input class="brand-checkbox" type="checkbox" value="{{ $brand->id }}" id="brand{{ $brand->id }}" @checked(in_array($brand->id, (array) request('brands', [])))><span>{{ $brand->name }} <small>({{ $brandCounts->get($brand->id, 0) }})</small></span></label>
                                    @endforeach
                                    <p class="f19-filter-empty" id="f19-brand-empty" hidden>Nessun marchio trovato.</p>
                                </div>
                            </div>
                        </details>
                        <details class="f19-filter-group" open>
                            <summary>Disponibilità</summary>
                            <div class="f19-filter-body"><label class="f19-filter-check"><input type="checkbox" id="f19-available" @checked(request('available') === '1')><span>Solo prodotti disponibili</span></label></div>
                        </details>
                        <div class="f19-filter-footer"><button type="button" id="f19-filter-done">Mostra risultati</button></div>
                    </div>
                    <div class="f19-shipping-mini"><i class="fal fa-truck" aria-hidden="true"></i><div><strong>Spedizioni veloci: 1–2 giorni</strong>Gratuite per ordini superiori a €49,90</div></div>
                </aside>
                <section class="f19-catalog-main" aria-label="Prodotti">
                    <div class="f19-catalog-toolbar">
                        <p class="f19-catalog-total" id="f19-catalog-total" aria-live="polite">{{ number_format($products->total(), 0, ',', '.') }} {{ $products->total() === 1 ? 'prodotto' : 'prodotti' }}</p>
                        <button type="button" class="f19-filter-toggle" id="show-filters" aria-controls="f19-filter-panel" aria-expanded="false"><i class="far fa-filter" aria-hidden="true"></i> Filtri</button>
                        <label class="f19-catalog-sort"><span>Ordina per:</span>
                            <select id="f19-sort" aria-label="Ordina per">
                                <option value="default" @selected(request('sort','default') === 'default')>Rilevanza</option>
                                <option value="price_asc" @selected(request('sort') === 'price_asc')>Prezzo crescente</option>
                                <option value="price_desc" @selected(request('sort') === 'price_desc')>Prezzo decrescente</option>
                                <option value="newest" @selected(request('sort') === 'newest')>Novità</option>
                                <option value="name_asc" @selected(request('sort') === 'name_asc')>Nome A–Z</option>
                            </select>
                        </label>
                        <div class="f19-view-toggle" aria-label="Visualizzazione">
                            <button type="button" id="f19-grid-view" aria-label="Griglia" aria-pressed="true"><i class="far fa-th-large" aria-hidden="true"></i></button>
                            <button type="button" id="f19-list-view" aria-label="Lista" aria-pressed="false"><i class="far fa-list" aria-hidden="true"></i></button>
                        </div>
                    </div>
                    <div id="products-filter-error" class="alert alert-warning d-none" role="alert">Non è stato possibile aggiornare i prodotti. Riprova.</div>
                    <div id="products-wrapper">@include('products.partials', ['products' => $products])</div>
                    @include('products.f19-pagination', ['products' => $products])
                </section>
            </div>
        </div>
    </div>
</main>
@endsection

@section('js')
<script>
(function ($) {
    'use strict';
    let searchTimer = null, pendingProducts = null, productRequestVersion = 0;
    const root = document.getElementById('f19-catalog');
    const wrapper = document.getElementById('products-wrapper');
    const panel = document.getElementById('f19-filter-panel');
    const trigger = document.getElementById('show-filters');
    const backdrop = document.getElementById('f19-filter-backdrop');
    const mobile = window.matchMedia('(max-width: 991.98px)');

    // Keep the existing Blade fragment and group/variant behavior; only decorate its product layout.
    function decorateResults() {
        const cards = [...wrapper.querySelectorAll('.product-item')];
        if (!cards.length) return;
        let cells = cards;
        let grid = cards[0].parentElement;
        // A single result may be wrapped in a Bootstrap column; use its row, not the column.
        const firstParentIsColumn = [...grid.classList].some(name => name === 'col' || name.startsWith('col-'));
        if (firstParentIsColumn || !cards.every(card => card.parentElement === grid)) {
            cells = cards.map(card => card.parentElement);
            grid = cells[0].parentElement;
            if (!grid || !cells.every(cell => cell.parentElement === grid)) return;
        }
        grid.classList.add('f19-result-grid');
        cells.forEach(cell => cell.classList.add('f19-result-cell'));
    }

    function closeDrawer(restoreFocus = true) {
        const wasOpen = panel.classList.contains('is-open');
        panel.classList.remove('is-open');
        panel.removeAttribute('role');
        panel.removeAttribute('aria-modal');
        backdrop.classList.remove('is-open');
        document.body.classList.remove('f19-catalog-drawer-open');
        trigger.setAttribute('aria-expanded', 'false');
        if (wasOpen && mobile.matches && restoreFocus) trigger.focus();
    }
    function openDrawer() {
        if (!mobile.matches) return;
        panel.classList.add('is-open');
        panel.setAttribute('role','dialog');
        panel.setAttribute('aria-modal','true');
        backdrop.classList.add('is-open');
        document.body.classList.add('f19-catalog-drawer-open');
        trigger.setAttribute('aria-expanded','true');
        document.getElementById('f19-filter-close').focus();
    }
    trigger.addEventListener('click', openDrawer);
    document.getElementById('f19-filter-close').addEventListener('click', () => closeDrawer());
    document.getElementById('f19-filter-done').addEventListener('click', () => closeDrawer());
    backdrop.addEventListener('click', () => closeDrawer());
    document.addEventListener('keydown', function(e) {
        if (!panel.classList.contains('is-open')) return;
        if (e.key === 'Escape') { e.preventDefault(); closeDrawer(); }
        if (e.key === 'Tab') {
            const focusables = [...panel.querySelectorAll('button:not([disabled]), input:not([disabled]), summary, a[href], select')].filter(el => el.getClientRects().length);
            if (!focusables.length) return;
            const first = focusables[0], last = focusables[focusables.length - 1];
            if (e.shiftKey && (document.activeElement === first || !panel.contains(document.activeElement))) { e.preventDefault(); last.focus(); }
            else if (!e.shiftKey && (document.activeElement === last || !panel.contains(document.activeElement))) { e.preventDefault(); first.focus(); }
        }
    });
    const onBreakpoint = () => { if (!mobile.matches) closeDrawer(false); };
    if (mobile.addEventListener) mobile.addEventListener('change', onBreakpoint);
    else mobile.addListener(onBreakpoint);

    function setLayout(list) {
        root.classList.toggle('f19-list-mode', list);
        document.getElementById('f19-grid-view').setAttribute('aria-pressed', list ? 'false' : 'true');
        document.getElementById('f19-list-view').setAttribute('aria-pressed', list ? 'true' : 'false');
    }
    document.getElementById('f19-grid-view').addEventListener('click', () => setLayout(false));
    document.getElementById('f19-list-view').addEventListener('click', () => setLayout(true));
    decorateResults();

    function normalize(value) { return value.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase().trim(); }
    function filterBrands() {
        const query = normalize(document.getElementById('f19-brand-search').value);
        let visible = 0;
        document.querySelectorAll('#f19-brand-list .f19-brand-row').forEach(row => {
            const matches = normalize(row.textContent).includes(query);
            row.hidden = !matches;
            if (matches) visible++;
        });
        document.getElementById('f19-brand-empty').hidden = visible > 0;
    }
    document.getElementById('f19-brand-search').addEventListener('input', filterBrands);
    filterBrands();

    // Dopo i filtri AJAX si torna a pagina 1; ricrea i link usando il totale reale.
    function updatePageNavigation(total, queryString) {
        const nav = root.querySelector('.f19-page-nav');
        if (!nav) return;
        const last = Math.max(1, Math.ceil(total / {{ (int) $products->perPage() }}));
        nav.hidden = last <= 1;
        nav.querySelector('.f19-page-status').textContent = 'Pagina 1 di ' + last.toLocaleString('it-IT');
        const links = nav.querySelector('.f19-page-links');
        links.replaceChildren();
        function item(text, page, label, active = false) {
            const el = document.createElement(page ? 'a' : 'span');
            el.className = 'f19-page-link' + (active ? ' is-current' : (!page ? ' f19-page-disabled' : ''));
            el.textContent = text;
            if (page) {
                const params = new URLSearchParams(queryString);
                params.set('page', page);
                el.href = window.location.pathname + '?' + params.toString();
                el.setAttribute('aria-label', label || 'Pagina ' + page);
            } else if (active) el.setAttribute('aria-current', 'page');
            else el.setAttribute('aria-disabled', 'true');
            links.append(el);
        }
        item('‹', null);
        item('1', null, '', true);
        if (last > 1) item('2', 2);
        if (last > 3) { const ellipsis = document.createElement('span'); ellipsis.className = 'f19-page-ellipsis'; ellipsis.textContent = '…'; ellipsis.setAttribute('aria-hidden','true'); links.append(ellipsis); }
        if (last > 2) item(String(last), last);
        item('›', last > 1 ? 2 : null, 'Pagina successiva');
    }

    function updateProducts(scrollToTop = false) {
        clearTimeout(searchTimer);
        const version = ++productRequestVersion;
        if (pendingProducts) pendingProducts.abort();
        const params = new URLSearchParams();
        const search = $('#search').val().trim();
        const subCategory = $('.f19-sub-category.active').data('id');
        if (search) params.set('search', search);
        if (subCategory) params.set('sub_category', subCategory);
        $('.brand-checkbox:checked').each(function () { params.append('brands[]', $(this).val()); });

        let min = $('#f19-min-price').val(), max = $('#f19-max-price').val();
        if (min !== '' && max !== '' && Number(min) > Number(max)) {
            [min, max] = [max, min];
            $('#f19-min-price').val(min); $('#f19-max-price').val(max);
        }
        if (min !== '') params.set('min_price', min);
        if (max !== '') params.set('max_price', max);
        if ($('#f19-available').prop('checked')) params.set('available', '1');
        if ($('#f19-sort').val() !== 'default') params.set('sort', $('#f19-sort').val());
        const queryString = params.toString();
        const requestParams = new URLSearchParams(queryString);
        requestParams.set('_partial', '1');
        $('#products-filter-error').addClass('d-none');
        $('#products-wrapper').attr('aria-busy', 'true');
        pendingProducts = $.ajax({
            url: window.location.pathname,
            data: requestParams.toString(),
            dataType: 'html'
        }).done(function (html, status, xhr) {
            if (version !== productRequestVersion) return;
            if (xhr.getResponseHeader('X-Farmacia19-Partial') !== 'products') {
                $('#products-filter-error').removeClass('d-none'); return;
            }
            $('#products-wrapper').html(html);
            decorateResults();
            const count = xhr.getResponseHeader('X-Farmacia19-Total');
            if (count !== null && /^\d+$/.test(count)) {
                $('#f19-catalog-total').text(Number(count).toLocaleString('it-IT') + (Number(count) === 1 ? ' prodotto' : ' prodotti'));
                updatePageNavigation(Number(count), queryString);
            }
            history.replaceState(null, '', window.location.pathname + (queryString ? '?' + queryString : ''));
            if (scrollToTop) $('html, body').stop(true).animate({scrollTop: 0}, 200);
        }).fail(function (_, status) {
            if (version === productRequestVersion && status !== 'abort') $('#products-filter-error').removeClass('d-none');
        }).always(function () {
            if (version === productRequestVersion) {
                pendingProducts = null;
                $('#products-wrapper').removeAttr('aria-busy');
            }
        });
    }

    $('#search').on('input', function () {
        clearTimeout(searchTimer);
        ++productRequestVersion;
        if (pendingProducts) pendingProducts.abort();
        searchTimer = setTimeout(updateProducts, 350);
    });
    $('#f19-product-search,#f19-price-form').on('submit', function(e) { e.preventDefault(); updateProducts(); });
    $('.f19-sub-category').on('click', function () {
        $('.f19-sub-category').removeClass('active').attr('aria-pressed','false');
        $(this).addClass('active').attr('aria-pressed','true');
        updateProducts();
    });
    $('.brand-checkbox,#f19-available,#f19-sort').on('change', function () { updateProducts(); });
    $('#reset-filters').on('click', function () {
        $('#search,#f19-brand-search,#f19-min-price,#f19-max-price').val('');
        $('.brand-checkbox,#f19-available').prop('checked', false);
        $('#f19-sort').val('default');
        $('.f19-sub-category').removeClass('active').attr('aria-pressed','false').filter('[data-id="0"]').addClass('active').attr('aria-pressed','true');
        filterBrands();
        updateProducts(true);
    });
})(jQuery);
</script>
@endsection
