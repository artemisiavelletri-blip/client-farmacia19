@extends('master')

@php
    $filters = array_merge(['q' => '', 'status' => 'all', 'from' => '', 'to' => ''], $filters ?? []);
    $hasFilters = $filters['q'] !== '' || $filters['status'] !== 'all' || $filters['from'] !== '' || $filters['to'] !== '';
    $statusTabs = ['all' => 'Tutti', 'active' => 'In corso', 'delivered' => 'Consegnati', 'cancelled' => 'Annullati'];
    $orderStatuses = [
        'pending' => ['Ordinato', 'pending', 'far fa-clock'],
        'processing' => ['In lavorazione', 'processing', 'fas fa-box'],
        'shipped' => ['Spedito', 'shipped', 'fas fa-truck'],
        'delivered' => ['Consegnato', 'delivered', 'fas fa-check-circle'],
        'cancelled' => ['Annullato', 'cancelled', 'fas fa-times-circle'],
    ];
    $placeholderImage = asset('/storage-admin/products/file-non-disponibile.jpg');
@endphp

@section('css')
<style>
.f19-olist {--ol-ink:#07364c;--ol-muted:#586e7d;--ol-line:#dce7eb;--ol-accent:#008b82;--ol-dark:#006c64;--ol-pale:#eaf8f6;--ol-bg:#f3f7fa;color:var(--ol-ink);background:var(--ol-bg);padding:36px 0 58px;}
.f19-olist .container {max-width:1320px;}
.f19-olist h1 {margin:0 0 6px;color:var(--ol-ink);font-size:clamp(28px,3vw,38px);font-weight:750;line-height:1.2;letter-spacing:-.7px;}
.f19-olist-title {margin-bottom:22px;}
.f19-olist-title p {margin:0;color:var(--ol-muted);font-size:15px;}
.f19-olist-panel {background:#fff;border:1px solid var(--ol-line);border-radius:14px;box-shadow:0 3px 12px rgba(7,54,76,.04);overflow:hidden;}
.f19-olist-tools {padding:20px 24px 0;}
.f19-olist-form {display:flex;align-items:flex-end;gap:12px;flex-wrap:wrap;margin:0 0 17px;}
.f19-olist-field {display:flex;flex-direction:column;min-width:0;gap:6px;flex:0 1 152px;}
.f19-olist-field.search {flex:1 1 220px;}
.f19-olist-field label {font-size:13px;font-weight:650;line-height:1.25;color:var(--ol-ink);margin:0;}
.f19-olist-input {display:flex;align-items:center;gap:9px;border:1px solid #d5e0e5;border-radius:8px;min-height:44px;background:white;padding:0 12px;}
.f19-olist-input i {color:var(--ol-muted);flex:none;font-size:15px;}
.f19-olist-input input {width:100%;min-width:0;border:0!important;box-shadow:none!important;background:transparent;outline:0!important;padding:0!important;height:42px;font-size:14px;color:var(--ol-ink);}
.f19-olist-input:focus-within {border-color:var(--ol-accent);box-shadow:0 0 0 3px #dff3ef;}
.f19-olist-date input {color-scheme:light;}
.f19-olist-filter-btn,.f19-olist-reset {display:inline-flex;align-items:center;justify-content:center;gap:7px;min-height:44px;border-radius:8px;font-size:14px;font-weight:700;white-space:nowrap;padding:9px 16px;text-decoration:none;}
.f19-olist-filter-btn {border:1px solid var(--ol-dark);background:var(--ol-dark);color:#fff;}
.f19-olist-filter-btn:hover {background:#005e57;color:#fff;}
.f19-olist-reset {border:1px solid var(--ol-line);color:var(--ol-muted);background:#fff;}
.f19-olist-reset:hover {color:var(--ol-dark);background:var(--ol-pale);}
.f19-olist-tabs {display:flex;gap:24px;align-items:center;overflow-x:auto;scrollbar-width:thin;}
.f19-olist-tab {display:block;flex:none;position:relative;padding:13px 2px;color:var(--ol-muted);font-size:14px;font-weight:650;border-bottom:3px solid transparent;text-decoration:none;white-space:nowrap;}
.f19-olist-tab:hover,.f19-olist-tab.active {color:var(--ol-dark);}
.f19-olist-tab.active {border-bottom-color:var(--ol-accent);}
.f19-olist-result {padding:12px 24px;background:#fff;border-top:1px solid var(--ol-line);color:var(--ol-muted);font-size:13px;}
.f19-olist-table {width:100%;border-spacing:0;border-collapse:collapse;table-layout:fixed;margin:0;}
.f19-olist-table th {background:#f5f8fa;color:var(--ol-muted);font-weight:650;font-size:12px;padding:13px 12px;border-top:1px solid var(--ol-line);border-bottom:1px solid var(--ol-line);text-align:left;white-space:nowrap;}
.f19-olist-table td {vertical-align:middle;border-bottom:1px solid var(--ol-line);padding:15px 12px;font-size:14px;line-height:1.45;overflow-wrap:anywhere;}
.f19-olist-table th:first-child,.f19-olist-table td:first-child {padding-left:24px;}
.f19-olist-table th:last-child,.f19-olist-table td:last-child {padding-right:24px;text-align:right;}
.f19-olist-table tbody tr {transition:background .16s ease;}
.f19-olist-table tbody tr:hover {background:#f6fafb;}
.f19-olist-order {display:flex;flex-direction:column;align-items:flex-start;gap:3px;}
.f19-olist-number {color:var(--ol-dark);font-size:14px;font-weight:750;overflow-wrap:anywhere;}
.f19-olist-number:hover {color:var(--ol-accent);text-decoration:underline;}
.f19-olist-product {display:flex;align-items:center;min-width:0;gap:12px;}
.f19-olist-photo {width:66px;height:66px;flex:none;object-fit:contain;display:block;padding:5px;border:1px solid #e6edf0;border-radius:9px;background:#fff;}
.f19-olist-product-copy {min-width:0;}
.f19-olist-product-name {color:var(--ol-ink);font-size:14px;font-weight:650;line-height:1.4;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;}
.f19-olist-extra {display:block;font-size:12px;color:var(--ol-muted);margin-top:4px;}
.f19-olist-date-text {color:var(--ol-muted);font-size:13px;}
.f19-olist-money {color:var(--ol-ink);font-size:16px;font-weight:750;white-space:nowrap;font-variant-numeric:tabular-nums;}
.f19-olist-status {display:inline-flex;align-items:center;gap:6px;padding:6px 9px;border:1px solid transparent;border-radius:20px;font-size:12px;line-height:1.2;font-weight:650;white-space:nowrap;}
.f19-olist-status.pending {color:#925915;background:#fff5e3;border-color:#f6e5c4;}
.f19-olist-status.processing {color:#22618b;background:#eaf4fb;border-color:#d6e8f3;}
.f19-olist-status.shipped {color:var(--ol-dark);background:var(--ol-pale);border-color:#d0ede8;}
.f19-olist-status.delivered {color:#23723e;background:#eaf7ed;border-color:#d1ead6;}
.f19-olist-status.cancelled {color:#b32d29;background:#fff1f0;border-color:#f6d5d2;}
.f19-olist-status.neutral {color:var(--ol-muted);background:#eef2f4;border-color:#dce4e7;}
.f19-olist-detail {display:inline-flex;align-items:center;justify-content:center;gap:8px;border:1px solid #b8dcd8;color:var(--ol-dark);background:#fff;border-radius:8px;min-height:40px;padding:8px 11px;font-size:13px;font-weight:700;white-space:nowrap;text-decoration:none;}
.f19-olist-detail:hover {background:var(--ol-dark);color:white;border-color:var(--ol-dark);}
.f19-olist a:focus-visible,.f19-olist button:focus-visible {outline:2px solid var(--ol-dark);outline-offset:3px;}
.f19-olist-foot {padding:18px 24px;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;color:var(--ol-muted);font-size:13px;}
.f19-olist-foot nav,.f19-olist-foot .pagination {margin:0;}
.f19-olist-foot .page-link {color:var(--ol-dark);}
.f19-olist-foot .page-item.active .page-link {background:var(--ol-dark);border-color:var(--ol-dark);color:white;}
.f19-olist-empty {padding:48px 20px;text-align:center;border-top:1px solid var(--ol-line);}
.f19-olist-empty-icon {display:grid;place-items:center;width:58px;height:58px;margin:0 auto 15px;border-radius:50%;background:var(--ol-pale);color:var(--ol-dark);font-size:24px;}
.f19-olist-empty h2 {font-size:20px;color:var(--ol-ink);margin:0 0 8px;}
.f19-olist-empty p {color:var(--ol-muted);font-size:14px;margin:0 0 16px;}
.f19-olist-errors {color:#b32d29;background:#fff1f0;border:1px solid #f6d5d2;border-radius:8px;padding:12px 16px;margin-bottom:14px;font-size:14px;}
.f19-olist-errors ul {margin:0;padding-left:17px;}
.f19-olist-mobile-label {display:none;}
@media (max-width:1199px) and (min-width:1100px) {
    .f19-olist-table td,.f19-olist-table th {padding-left:8px;padding-right:8px;}
    .f19-olist-table th:first-child,.f19-olist-table td:first-child {padding-left:16px;}
    .f19-olist-table th:last-child,.f19-olist-table td:last-child {padding-right:16px;}
    .f19-olist-detail {font-size:12px;padding:8px;}
    .f19-olist-status {font-size:11px;padding:5px 7px;}
    .f19-olist-photo {width:54px;height:54px;}
}
@media (max-width:1099px) {
    .f19-olist-table,.f19-olist-table tbody {display:block;}
    .f19-olist-table thead {position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0;}
    .f19-olist-table colgroup {display:none;}
    .f19-olist-table tbody tr {display:grid;grid-template-columns:minmax(0,1fr) auto;grid-template-areas:"number status" "product product" "date total" "action action";gap:12px 10px;padding:17px 20px;border-bottom:1px solid var(--ol-line);align-items:center;}
    .f19-olist-table tbody td,.f19-olist-table tbody td:first-child,.f19-olist-table tbody td:last-child {display:block;padding:0;border:0;min-width:0;text-align:left;}
    .f19-olist-cell-order {grid-area:number;}
    .f19-olist-cell-product {grid-area:product;}
    .f19-olist-cell-date {grid-area:date;}
    .f19-olist-cell-total {grid-area:total;justify-self:end;text-align:right!important;}
    .f19-olist-cell-status {grid-area:status;justify-self:end;}
    .f19-olist-cell-action {grid-area:action;}
    .f19-olist-cell-action .f19-olist-detail {width:100%;min-height:42px;}
    .f19-olist-mobile-label {display:block;color:var(--ol-muted);font-size:11px;font-weight:600;line-height:1.2;margin-bottom:4px;}
    .f19-olist-product-name {-webkit-line-clamp:3;}
    .f19-olist-result {border-bottom:1px solid var(--ol-line);}
}
@media (max-width:575px) {
    .f19-olist {padding:25px 0 35px;}
    .f19-olist-title {margin-bottom:16px;}
    .f19-olist-title p {font-size:13px;}
    .f19-olist-tools {padding:15px 14px 0;}
    .f19-olist-form {display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;}
    .f19-olist-field.search {grid-column:1/-1;}
    .f19-olist-field {width:100%;}
    .f19-olist-input {padding:0 9px;}
    .f19-olist-input input {font-size:16px;}
    .f19-olist-date input {font-size:13px;}
    .f19-olist-filter-btn,.f19-olist-reset {width:100%;padding:8px 10px;}
    .f19-olist-filter-btn:last-child {grid-column:1/-1;}
    .f19-olist-tabs {gap:18px;}
    .f19-olist-tab {font-size:13px;padding:11px 1px;}
    .f19-olist-result {padding:10px 14px;}
    .f19-olist-table tbody tr {padding:15px 14px;}
    .f19-olist-photo {width:58px;height:58px;}
    .f19-olist-number {font-size:13px;}
    .f19-olist-status {font-size:11px;padding:5px 8px;}
    .f19-olist-foot {padding:13px 14px;}
}
@media(prefers-reduced-motion:reduce) {.f19-olist-table tbody tr {transition:none;}}
</style>
@endsection

@section('content')
<main class="main">
    <section class="f19-olist">
        <div class="container">
            <header class="f19-olist-title">
                <h1>I miei ordini</h1>
                <p>Consulta i tuoi acquisti e lo stato dei tuoi ordini.</p>
            </header>

            <div class="f19-olist-panel">
                <div class="f19-olist-tools">
                    @if($errors->any())
                        <div class="f19-olist-errors" role="alert">
                            <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                        </div>
                    @endif
                    <form class="f19-olist-form" action="{{ url('/order-list') }}" method="GET" role="search">
                        <input type="hidden" name="status" value="{{ $filters['status'] }}">
                        <div class="f19-olist-field search">
                            <label for="f19-order-search">Numero ordine</label>
                            <div class="f19-olist-input">
                                <i class="fas fa-search" aria-hidden="true"></i>
                                <input id="f19-order-search" type="search" name="q" value="{{ $filters['q'] }}" placeholder="Cerca numero ordine" maxlength="80">
                            </div>
                        </div>
                        <div class="f19-olist-field">
                            <label for="f19-order-from">Dal</label>
                            <div class="f19-olist-input f19-olist-date">
                                <input id="f19-order-from" name="from" type="date" value="{{ $filters['from'] }}">
                            </div>
                        </div>
                        <div class="f19-olist-field">
                            <label for="f19-order-to">Al</label>
                            <div class="f19-olist-input f19-olist-date">
                                <input id="f19-order-to" name="to" type="date" value="{{ $filters['to'] }}">
                            </div>
                        </div>
                        <button class="f19-olist-filter-btn" type="submit"><i class="fas fa-search" aria-hidden="true"></i> Cerca</button>
                        @if($hasFilters)
                            <a class="f19-olist-reset" href="{{ url('/order-list') }}">Azzera filtri</a>
                        @endif
                    </form>
                    <nav class="f19-olist-tabs" aria-label="Filtra gli ordini per stato">
                        @foreach($statusTabs as $key => $label)
                            @php
                                $tabFilters = array_filter(array_merge($filters, ['status' => $key]), fn ($value) => $value !== '' && $value !== 'all');
                                $tabUrl = url('/order-list') . ($tabFilters ? '?' . http_build_query($tabFilters) : '');
                            @endphp
                            <a class="f19-olist-tab {{ $filters['status'] === $key ? 'active' : '' }}" href="{{ $tabUrl }}" @if($filters['status'] === $key) aria-current="page" @endif>{{ $label }}</a>
                        @endforeach
                    </nav>
                </div>

                <div class="f19-olist-result">{{ $orders->total() }} {{ $orders->total() === 1 ? 'ordine' : 'ordini' }}{{ $hasFilters ? ' trovati' : '' }}</div>
                @if($orders->count())
                    <table class="f19-olist-table" aria-label="Lista dei miei ordini">
                        <colgroup>
                            <col style="width:16%">
                            <col style="width:27%">
                            <col style="width:15%">
                            <col style="width:10%">
                            <col style="width:16%">
                            <col style="width:16%">
                        </colgroup>
                        <thead>
                            <tr>
                                <th scope="col">Numero ordine</th>
                                <th scope="col">Prodotti</th>
                                <th scope="col">Data di acquisto</th>
                                <th scope="col">Totale</th>
                                <th scope="col">Stato</th>
                                <th scope="col">Dettagli</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($orders as $order)
                                @php
                                    $firstItem = $order->items->first();
                                    $product = $firstItem?->product;
                                    $productName = $firstItem?->product_name ?: ($product?->name ?: 'Prodotto non disponibile');
                                    $image = $product?->image ? asset('/storage-admin/' . $product->image) : $placeholderImage;
                                    $otherItems = max(0, $order->items->count() - 1);
                                    $totalQuantity = (int) $order->items->sum('quantity');
                                    $status = $orderStatuses[$order->status] ?? ['Stato non disponibile', 'neutral', 'far fa-question-circle'];
                                    $detailUrl = url('/order-detail/' . rawurlencode($order->order_number));
                                @endphp
                                <tr>
                                    <td class="f19-olist-cell-order">
                                        <span class="f19-olist-mobile-label">Numero ordine</span>
                                        <div class="f19-olist-order">
                                            <a class="f19-olist-number" href="{{ $detailUrl }}">#{{ $order->order_number }}</a>
                                        </div>
                                    </td>
                                    <td class="f19-olist-cell-product">
                                        <div class="f19-olist-product">
                                            <img class="f19-olist-photo" src="{{ $image }}" alt="" width="66" height="66" loading="lazy" decoding="async" data-fallback="{{ $placeholderImage }}" onerror="this.onerror=null;this.src=this.dataset.fallback">
                                            <div class="f19-olist-product-copy">
                                                <span class="f19-olist-product-name" title="{{ $productName }}">{{ $productName }}</span>
                                                @if($otherItems > 0)
                                                    <span class="f19-olist-extra">+ {{ $otherItems }} {{ $otherItems === 1 ? 'altro prodotto' : 'altri prodotti' }}</span>
                                                @elseif($totalQuantity > 1)
                                                    <span class="f19-olist-extra">Quantità: {{ $totalQuantity }}</span>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="f19-olist-cell-date">
                                        <span class="f19-olist-mobile-label">Data di acquisto</span>
                                        <span class="f19-olist-date-text">{{ $order->created_at?->translatedFormat('d F Y') ?? '—' }}</span>
                                    </td>
                                    <td class="f19-olist-cell-total">
                                        <span class="f19-olist-mobile-label">Totale</span>
                                        <strong class="f19-olist-money">€{{ number_format((float) $order->total, 2, ',', '.') }}</strong>
                                    </td>
                                    <td class="f19-olist-cell-status">
                                        <span class="f19-olist-status {{ $status[1] }}"><i class="{{ $status[2] }}" aria-hidden="true"></i>{{ $status[0] }}</span>
                                    </td>
                                    <td class="f19-olist-cell-action">
                                        <a class="f19-olist-detail" href="{{ $detailUrl }}" aria-label="Dettagli ordine {{ $order->order_number }}">Dettagli ordine <i class="fas fa-chevron-right" aria-hidden="true"></i></a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <div class="f19-olist-foot">
                        <span>{{ $orders->firstItem() }}–{{ $orders->lastItem() }} di {{ $orders->total() }} ordini</span>
                        {{ $orders->links() }}
                    </div>
                @else
                    <div class="f19-olist-empty">
                        <span class="f19-olist-empty-icon"><i class="fas {{ $hasFilters ? 'fa-search' : 'fa-shopping-bag' }}" aria-hidden="true"></i></span>
                        <h2>{{ $hasFilters ? 'Nessun ordine trovato' : 'Non hai ancora effettuato ordini' }}</h2>
                        <p>{{ $hasFilters ? 'Prova a modificare il numero ordine, il periodo o lo stato.' : 'I tuoi acquisti saranno visualizzati qui.' }}</p>
                        @if($hasFilters || $orders->currentPage() > 1)
                            <a class="f19-olist-detail" href="{{ url('/order-list') }}">Torna a tutti gli ordini <i class="fas fa-chevron-right" aria-hidden="true"></i></a>
                        @else
                            <a class="f19-olist-detail" href="{{ url('/') }}">Continua gli acquisti <i class="fas fa-chevron-right" aria-hidden="true"></i></a>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </section>
</main>
@endsection
