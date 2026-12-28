@extends('master')

@php
    // Il dettaglio pubblico contiene dati personali: mostrare solo l'ordine del cliente autenticato.
    abort_unless(auth()->check() && (string) $order->user_id === (string) auth()->id(), 404);

    $orderBalance = \App\Services\F19OrderBalance::record($order->id);
    $order->loadMissing(['items.product', 'city', 'returns']);
    $orderState = (int) $order->status_step;
    $orderCancelled = $order->status === 'cancelled';
    $orderStates = [
        1 => ['In attesa', 'fas fa-clock', 'Il tuo ordine è in attesa.'],
        2 => ['In preparazione', 'fas fa-gear', 'Il tuo ordine è in preparazione.'],
        3 => ['Spedito', 'fas fa-truck', 'Il tuo ordine è stato spedito.'],
        4 => ['Consegnato', 'fas fa-check', 'Il tuo ordine è stato consegnato.'],
    ];
    $orderStatusLabel = $orderCancelled ? 'Annullato' : ($orderStates[$orderState][0] ?? 'Stato non disponibile');
    $orderStatusClass = $orderCancelled ? 'cancelled' : ($orderState === 4 ? 'delivered' : ($orderState === 0 ? 'neutral' : 'active'));
    $shippingStatusesDelivery = [
        'INIT' => 'Sono state aggiunte nuove spedizioni, il cui tracciamento è ancora in corso',
        'NO_RECORD' => 'Per questa spedizione non sono ancora disponibili informazioni di tracciamento',
        'INFO_RECEIVED' => 'Il corriere ha ricevuto la richiesta dal mittente e si sta preparando a ritirare il pacco',
        'IN_TRANSIT' => 'La spedizione è in transito',
        'WAITING_DELIVERY' => 'La spedizione è in consegna oppure è arrivata al punto di ritiro',
        'DELIVERY_FAILED' => "Il corriere ha tentato la consegna ma non è riuscito a causa di problemi con l'indirizzo, irreperibilità del destinatario, ecc.",
        'ABNORMAL' => '',
        'DELIVERED' => 'Pacco consegnato con successo',
        'EXPIRED' => '',
    ];
    $trackingEvents = collect($trackingData ?? []);
    $hasTrackingEvents = !$orderCancelled && !empty($order->tracking_number) && $trackingEvents->isNotEmpty();
    $return = $order->returns->first();
    $returnStage = $return ? ($return->refund_type !== null ? 3 : ($return->status >= 1 && $return->status != 2 ? 2 : ($return->status >= 0 && $return->status != 2 ? 1 : 0))) : 0;
    $returnSteps = [
        1 => ['Richiesta rimborso', 'fas fa-file-alt'],
        2 => ['In lavorazione', 'fas fa-clock'],
        3 => ['Rimborso emesso', 'fas fa-euro-sign'],
    ];
    $canEditReturnTracking = $return && $return->status == 1 && $return->refund_type === null;
    $orderPayment = match($order->payment_method) {
        'stripe' => ['Pagamento con carta', 'far fa-credit-card'],
        'paypal' => ['Pagamento con PayPal', 'fab fa-paypal'],
        'bank_transfer' => ['Pagamento con bonifico', 'fas fa-building-columns'],
        default => ['Pagamento con contrassegno', 'fas fa-money-bill-wave'],
    };
    $money = fn ($amount) => '€' . number_format((float) $amount, 2, ',', '.');
@endphp

@section('css')
<style>
.f19-order-page {
    --od-ink:#07364c; --od-muted:#586e7d; --od-line:#dce7eb; --od-accent:#008b82;
    --od-dark:#006c64; --od-pale:#eaf8f6; --od-red:#b32d29; --od-bg:#f3f7fa;
    color:var(--od-ink);background:var(--od-bg);padding:36px 0 58px;
}
.f19-order-page .container {max-width:1320px;}
.f19-order-page h1,.f19-order-page h2,.f19-order-page h3 {color:var(--od-ink);margin:0;}
.f19-order-back {display:inline-flex;align-items:center;gap:8px;color:var(--od-dark);font-weight:650;font-size:14px;margin-bottom:12px;}
.f19-order-back:hover {color:var(--od-accent);}
.f19-order-title-row {display:flex;align-items:center;justify-content:space-between;gap:14px;margin:0 0 22px;}
.f19-order-title-row h1 {font-size:clamp(25px,3vw,38px);font-weight:750;line-height:1.2;overflow-wrap:anywhere;letter-spacing:-.7px;}
.f19-order-title-row p {font-size:14px;color:var(--od-muted);margin:5px 0 0;}
.f19-order-title-meta {display:flex;align-items:center;gap:9px;flex-shrink:0;}
.f19-od-status {display:inline-flex;align-items:center;gap:6px;min-height:31px;border-radius:20px;padding:5px 11px;font-size:13px;font-weight:650;white-space:nowrap;border:1px solid transparent;}
.f19-od-status::before {content:"";width:7px;height:7px;border-radius:50%;background:currentColor;}
.f19-od-status.active {color:var(--od-dark);background:#e8f7f5;border-color:#ccece6;}
.f19-od-status.delivered {color:#23723e;background:#eaf7ed;border-color:#d1ead6;}
.f19-od-status.cancelled {color:var(--od-red);background:#fff1f0;border-color:#f6d5d2;}
.f19-od-status.neutral {color:var(--od-muted);background:#eef2f4;border-color:#dce4e7;}
.f19-od-actions .dropdown-toggle {display:inline-flex;align-items:center;gap:7px;border:1px solid var(--od-line);background:#fff;color:var(--od-ink);border-radius:8px;padding:7px 11px;font-size:13px;font-weight:600;}
.f19-od-actions .dropdown-menu {border:1px solid var(--od-line);border-radius:9px;padding:5px;box-shadow:0 8px 26px rgba(7,54,76,.12);}
.f19-od-actions .dropdown-item {font-size:14px;padding:9px 12px;border-radius:6px;color:var(--od-ink);}
.f19-od-actions .dropdown-item:hover {background:var(--od-pale);}
.f19-od-card {background:#fff;border:1px solid var(--od-line);border-radius:14px;box-shadow:0 3px 12px rgba(7,54,76,.04);padding:21px 23px;min-width:0;}
.f19-od-card h2 {font-size:20px;font-weight:750;letter-spacing:-.25px;line-height:1.35;}
.f19-od-state {margin-bottom:20px;}
.f19-od-state-head {display:flex;align-items:center;justify-content:space-between;gap:12px;}
.f19-od-state-head p {margin:3px 0 0;color:var(--od-muted);font-size:14px;}
.f19-od-track-btn {display:inline-flex;align-items:center;justify-content:center;gap:8px;border-radius:9px;background:var(--od-dark);color:#fff!important;padding:10px 14px;min-height:42px;font-size:14px;font-weight:700;white-space:nowrap;text-decoration:none;}
.f19-od-track-btn:hover {background:#005e57;}
.f19-od-progress {--od-cols:4;display:grid;grid-template-columns:repeat(var(--od-cols),minmax(0,1fr));list-style:none;padding:0;margin:25px 0 5px;}
.f19-od-progress.refund {--od-cols:3;margin-top:22px;}
.f19-od-progress li {position:relative;text-align:center;min-width:0;display:flex;flex-direction:column;align-items:center;gap:8px;color:#7a8c99;font-size:13px;font-weight:600;line-height:1.35;}
.f19-od-progress li:not(:first-child)::before {content:"";position:absolute;z-index:0;top:24px;left:-50%;width:100%;height:3px;background:#d9e3e7;}
.f19-od-progress li.is-done:not(:first-child)::before,.f19-od-progress li.is-current:not(:first-child)::before {background:var(--od-accent);}
.f19-od-step-icon {position:relative;z-index:1;display:grid;place-items:center;flex:none;width:49px;height:49px;border:2px solid #d5e0e5;border-radius:50%;background:white;color:#91a1ac;font-size:18px;}
.f19-od-progress li.is-done,.f19-od-progress li.is-current {color:var(--od-ink);}
.f19-od-progress li.is-done .f19-od-step-icon {background:var(--od-accent);color:#fff;border-color:var(--od-accent);}
.f19-od-progress li.is-current .f19-od-step-icon {background:var(--od-accent);color:#fff;border-color:var(--od-accent);box-shadow:0 0 0 6px #e2f5f2;}
.f19-od-progress li.is-current {font-weight:750;}
.f19-od-progress li .f19-od-step-label {position:relative;z-index:1;max-width:100%;padding:0 4px;overflow-wrap:break-word;}
.f19-od-notice {display:flex;align-items:flex-start;gap:12px;border-radius:12px;padding:15px 17px;border:1px solid #dbe8ed;background:#f1f7fa;font-size:14px;line-height:1.45;color:var(--od-muted);}
.f19-od-notice strong {display:block;font-size:16px;margin-bottom:2px;}
.f19-od-notice i {flex:none;font-size:20px;margin-top:3px;}
.f19-od-notice.error {background:#fff1f0;color:var(--od-red);border-color:#f1cecb;}
.f19-od-notice.success {background:#edfaf0;color:#236e40;border-color:#d0ebd6;}
.f19-od-notice p {margin:0;color:inherit;}
.f19-od-notice.terminal {margin-top:4px;}
.f19-od-tracking {margin-top:20px;padding:15px 17px;background:#f5f9fa;border:1px solid #e1eaee;border-radius:11px;scroll-margin-top:155px;}
.f19-od-tracking-title {display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;}
.f19-od-tracking-title h3 {font-size:16px;font-weight:700;}
.f19-od-tracking-code {font-size:13px;font-weight:650;color:var(--od-dark);overflow-wrap:anywhere;}
.f19-od-tracking-message {font-size:13px;color:var(--od-muted);margin:6px 0 0;}
.f19-od-events {list-style:none;margin:17px 0 0;padding:0 0 0 3px;}
.f19-od-events li {position:relative;padding:0 0 17px 22px;border-left:2px solid #d8e6e9;margin-left:4px;}
.f19-od-events li:last-child {padding-bottom:0;border-left-color:transparent;}
.f19-od-events li::before {content:"";position:absolute;left:-6px;top:3px;width:10px;height:10px;border:2px solid #a9c5cb;border-radius:50%;background:#fff;}
.f19-od-events li:first-child::before {border-color:var(--od-accent);background:var(--od-accent);}
.f19-od-event-time {display:block;font-size:13px;font-weight:750;color:var(--od-ink);margin-bottom:2px;}
.f19-od-event-detail {font-size:14px;color:var(--od-ink);line-height:1.45;overflow-wrap:anywhere;margin:0;}
.f19-od-event-location {font-size:12px;color:var(--od-muted);margin:2px 0 0;overflow-wrap:anywhere;}
.f19-od-return {margin-bottom:20px;}
.f19-od-return .f19-od-notice {margin:12px 0 0;}
.f19-od-return .f19-od-track-btn {margin-top:12px;border:0;}
.f19-od-grid {display:grid;grid-template-columns:minmax(0,1.65fr) minmax(0,1fr);gap:20px;align-items:start;}
.f19-od-column {display:flex;flex-direction:column;gap:20px;min-width:0;}
.f19-od-products {list-style:none;margin:15px 0 0;padding:0;}
.f19-od-product {display:grid;grid-template-columns:76px minmax(0,1fr) auto;align-items:center;gap:15px;padding:13px 0;border-bottom:1px solid #edf2f4;}
.f19-od-product:first-child {padding-top:0;}
.f19-od-product:last-child {border-bottom:0;padding-bottom:0;}
.f19-od-product-image {width:76px;height:81px;display:grid;place-items:center;background:#fff;border:1px solid #e6edf0;border-radius:9px;overflow:hidden;padding:5px;flex:none;}
.f19-od-product-image img {width:100%;height:100%;object-fit:contain;}
.f19-od-product-info {min-width:0;}
.f19-od-product-name {color:var(--od-ink);font-weight:650;font-size:15px;line-height:1.4;overflow-wrap:anywhere;}
a.f19-od-product-name:hover {color:var(--od-accent);}
.f19-od-product-quantity {display:block;font-size:13px;color:var(--od-muted);margin-top:4px;}
.f19-od-product-price {font-size:17px;color:var(--od-ink);white-space:nowrap;}
.f19-od-address-body {display:flex;align-items:flex-start;gap:14px;margin-top:15px;}
.f19-od-address-icon,.f19-od-payment-icon {display:grid;place-items:center;width:42px;height:42px;flex:0 0 42px;border-radius:12px;background:var(--od-pale);color:var(--od-accent);font-size:21px;}
.f19-od-address-content {min-width:0;font-size:14px;color:var(--od-muted);line-height:1.6;overflow-wrap:anywhere;}
.f19-od-address-content strong {display:block;color:var(--od-ink);font-size:15px;}
.f19-od-address-content p {margin:0 0 2px;}
.f19-od-address-content i {color:var(--od-accent);margin-right:5px;}
.f19-od-summary dl {margin:16px 0 0;}
.f19-od-summary dl>div {display:flex;align-items:baseline;justify-content:space-between;gap:12px;margin:0 0 9px;font-size:14px;}
.f19-od-summary dt {color:var(--od-muted);font-weight:500;min-width:0;}
.f19-od-summary dd {margin:0;color:var(--od-ink);font-weight:650;text-align:right;white-space:nowrap;}
.f19-od-summary dl .f19-od-summary-discount dt,.f19-od-summary dl .f19-od-summary-discount dd {color:#257448;}
.f19-od-summary dl .f19-od-summary-total {border-top:1px solid var(--od-line);padding-top:14px;margin:14px 0 0;font-size:22px;}
.f19-od-summary-total dt,.f19-od-summary-total dd {font-weight:800;color:var(--od-ink);}
.f19-od-payment {display:flex;align-items:center;gap:11px;border-top:1px solid var(--od-line);padding-top:15px;margin-top:17px;}
.f19-od-payment>div:last-child {min-width:0;}
.f19-od-payment small {display:block;font-size:12px;color:var(--od-muted);}
.f19-od-payment strong {font-size:14px;color:var(--od-ink);font-weight:650;}
.f19-order-page a:focus-visible,.f19-order-page button:focus-visible {outline:2px solid var(--od-accent);outline-offset:3px;}
@media(max-width:991px) {
    .f19-order-page {padding:26px 0 40px;}
    .f19-od-grid {grid-template-columns:1fr;gap:15px;}
    .f19-od-column {gap:15px;}
    .f19-od-state,.f19-od-return {margin-bottom:15px;}
}
@media(max-width:575px) {
    .f19-order-page {padding:22px 0 32px;}
    .f19-order-title-row {align-items:flex-start;flex-direction:column;gap:9px;margin-bottom:15px;}
    .f19-order-title-row h1 {font-size:25px;}
    .f19-od-card {padding:15px 13px;border-radius:12px;}
    .f19-od-card h2 {font-size:18px;}
    .f19-od-state-head {align-items:flex-start;flex-direction:column;gap:9px;}
    .f19-od-track-btn {font-size:13px;min-height:38px;padding:8px 12px;}
    .f19-od-progress {margin-top:19px;}
    .f19-od-progress li {font-size:11px;gap:7px;}
    .f19-od-step-icon {width:37px;height:37px;font-size:14px;}
    .f19-od-progress li:not(:first-child)::before {top:18px;}
    .f19-od-progress li.is-current .f19-od-step-icon {box-shadow:0 0 0 4px #e2f5f2;}
    .f19-od-step-label {padding:0 2px!important;}
    .f19-od-tracking {padding:11px;margin-top:16px;scroll-margin-top:90px;}
    .f19-od-product {grid-template-columns:54px minmax(0,1fr);gap:7px 10px;}
    .f19-od-product-image {width:54px;height:64px;grid-row:span 2;}
    .f19-od-product-name {font-size:14px;}
    .f19-od-product-price {grid-column:2;font-size:15px;}
    .f19-od-summary dl .f19-od-summary-total {font-size:20px;}
}
</style>
@endsection

@section('content')
<main class="main f19-order-page">
    <div class="container">
        <a class="f19-order-back" href="/order-list"><i class="fas fa-arrow-left" aria-hidden="true"></i> I miei ordini</a>
        <div class="f19-order-title-row">
            <div>
                <h1>Ordine #{{ $order->order_number }}</h1>
                @if($order->created_at)<p>{{ $order->created_at->locale('it')->translatedFormat('j F Y') }}</p>@endif
            </div>
            <div class="f19-order-title-meta">
                <span class="f19-od-status {{ $orderStatusClass }}">{{ $orderBalance && $orderBalance->status==='due' && !$orderCancelled ? 'In attesa di saldo' : $orderStatusLabel }}</span>
                @if(!$orderBalance && ($cancelled || $refund) && !$order->refunds()->exists())
                    <div class="dropdown f19-od-actions">
                        <button class="dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">Azioni</button>
                        <div class="dropdown-menu dropdown-menu-end">
                            @if($cancelled)
                                <a class="dropdown-item" href="/settings/order-delete/{{ $order->order_number }}">Annulla ordine</a>
                            @endif
                            @if($refund)
                                <a class="dropdown-item" href="/refund-request/{{ $order->order_number }}">Richiedi rimborso</a>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </div>

        @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
        @if(session('error'))<div class="alert alert-danger" role="alert">{{ session('error') }}</div>@endif

        @if($orderBalance && $orderBalance->kind==='amendment' && !$orderCancelled)
        <div class="f19-od-card mb-3"><div class="f19-od-notice" style="background:#e8f5f2;color:#086c60;border-radius:10px;padding:14px"><i class="fas fa-sync-alt" aria-hidden="true"></i><div><strong>Il tuo ordine è stato aggiornato</strong><p>Consulta i prodotti aggiornati e il riepilogo del saldo.</p></div></div></div>
        @endif
        <section class="f19-od-card f19-od-state" aria-labelledby="f19-od-state-title">
            @if($orderCancelled)
                <div class="f19-od-notice error terminal">
                    <i class="far fa-times-circle" aria-hidden="true"></i>
                    <div><strong id="f19-od-state-title">Ordine annullato</strong><p>Questo ordine è stato annullato.</p></div>
                </div>
            @else
                <div class="f19-od-state-head">
                    <div><h2 id="f19-od-state-title">Stato dell'ordine</h2><p>{{ $orderStates[$orderState][2] ?? "Stato dell'ordine non disponibile." }}</p></div>
                    @if($hasTrackingEvents)
                        <a class="f19-od-track-btn" href="#f19-tracking-events"><i class="fas fa-truck" aria-hidden="true"></i> Traccia spedizione</a>
                    @endif
                </div>
                <ol class="f19-od-progress" aria-label="Avanzamento ordine">
                    @foreach($orderStates as $index => $stepInfo)
                        <li class="{{ $index < $orderState ? 'is-done' : ($index === $orderState ? 'is-current' : '') }}" @if($index === $orderState) aria-current="step" @endif>
                            <span class="f19-od-step-icon"><i class="{{ $index < $orderState ? 'fas fa-check' : $stepInfo[1] }}" aria-hidden="true"></i></span>
                            <span class="f19-od-step-label">{{ $stepInfo[0] }}</span>
                        </li>
                    @endforeach
                </ol>
                @if($order->tracking_number)
                    <div class="f19-od-tracking" id="f19-tracking-events">
                        <div class="f19-od-tracking-title">
                            <h3>Stato della spedizione</h3>
                            <span class="f19-od-tracking-code">Tracking: {{ $order->tracking_number }}</span>
                        </div>
                        @if(!empty($shippingStatusesDelivery[$status ?? '']))
                            <p class="f19-od-tracking-message">{{ $shippingStatusesDelivery[$status] }}</p>
                        @endif
                        @if($hasTrackingEvents)
                            <ol class="f19-od-events">
                                @foreach($trackingEvents as $event)
                                    @php $eventTimestamp = !empty($event['eventTime']) ? strtotime($event['eventTime']) : false; @endphp
                                    <li>
                                        <strong class="f19-od-event-time">{{ $eventTimestamp !== false ? date('d/m/Y H:i', $eventTimestamp) : 'Data non disponibile' }}</strong>
                                        <p class="f19-od-event-detail">{{ $event['eventDetail'] ?? '-' }}</p>
                                        <p class="f19-od-event-location"><i class="far fa-location-dot" aria-hidden="true"></i> Luogo: {{ $event['address'] ?? '-' }}</p>
                                    </li>
                                @endforeach
                            </ol>
                        @else
                            <p class="f19-od-tracking-message">Non sono ancora disponibili aggiornamenti di tracciamento.</p>
                        @endif
                    </div>
                @endif
            @endif
        </section>

        @if($return)
            <section class="f19-od-card f19-od-return" aria-labelledby="f19-od-return-title">
                <h2 id="f19-od-return-title">Stato reso/rimborso</h2>
                <ol class="f19-od-progress refund" aria-label="Avanzamento reso o rimborso">
                    @foreach($returnSteps as $index => $stepInfo)
                        <li class="{{ $index < $returnStage ? 'is-done' : ($index === $returnStage ? 'is-current' : '') }}" @if($index === $returnStage) aria-current="step" @endif>
                            <span class="f19-od-step-icon"><i class="{{ $index < $returnStage ? 'fas fa-check' : $stepInfo[1] }}" aria-hidden="true"></i></span>
                            <span class="f19-od-step-label">{{ $stepInfo[0] }}</span>
                        </li>
                    @endforeach
                </ol>
                @if($return->status == 2)
                    <div class="f19-od-notice error"><i class="far fa-times-circle" aria-hidden="true"></i><div><strong>Richiesta rifiutata</strong></div></div>
                @endif
                @if($return->refund_type !== null)
                    <div class="f19-od-notice success"><i class="far fa-check-circle" aria-hidden="true"></i><div><strong>Rimborso emesso</strong><p>È stato emesso un rimborso pari a {{ $money($return->refund_value) }}.</p></div></div>
                @else
                    @if($return->tracking_refund)
                        <div class="f19-od-notice"><i class="fas fa-truck" aria-hidden="true"></i><div><strong>Codice tracciamento del reso</strong><p>{{ $return->tracking_refund }}</p></div></div>
                    @endif
                    @if($canEditReturnTracking)
                        <button type="button" class="f19-od-track-btn" data-bs-toggle="modal" data-bs-target="#userModal">
                            {{ $return->tracking_refund ? 'Modifica tracciamento del reso' : 'Inserisci tracciamento del reso' }}
                        </button>
                    @endif
                @endif
            </section>
        @endif

        <div class="f19-od-grid">
            <div class="f19-od-column">
                <section class="f19-od-card" aria-labelledby="f19-od-products-title">
                    <h2 id="f19-od-products-title">Prodotti ordinati</h2>
                    <ul class="f19-od-products">
                        @forelse($order->items as $item)
                            @php
                                $product = $item->product;
                                $productCode = $product?->ean ?? $product?->minsan;
                                $productImage = $product?->image ?: 'products/file-non-disponibile.jpg';
                            @endphp
                            <li class="f19-od-product">
                                <div class="f19-od-product-image">
                                    <img src="{{ asset('/storage-admin/' . $productImage) }}" alt="" loading="lazy" decoding="async" onerror="this.onerror=null;this.src='{{ asset('/storage-admin/products/file-non-disponibile.jpg') }}';">
                                </div>
                                <div class="f19-od-product-info">
                                    @if($productCode)
                                        <a class="f19-od-product-name" href="/shop-single/{{ $productCode }}">{{ $item->product_name }}</a>
                                    @else
                                        <span class="f19-od-product-name">{{ $item->product_name }}</span>
                                    @endif
                                    <span class="f19-od-product-quantity">Quantità: {{ $item->quantity }}</span>
                                </div>
                                <strong class="f19-od-product-price">{{ $money($item->price * $item->quantity) }}</strong>
                            </li>
                        @empty
                            <li class="f19-od-product-quantity">Nessun prodotto disponibile.</li>
                        @endforelse
                    </ul>
                </section>

                <section class="f19-od-card" aria-labelledby="f19-od-address-title">
                    <h2 id="f19-od-address-title">Indirizzo di spedizione</h2>
                    <div class="f19-od-address-body">
                        <span class="f19-od-address-icon"><i class="far fa-location-dot" aria-hidden="true"></i></span>
                        <div class="f19-od-address-content">
                            @if($order->recipient_name)<strong>{{ $order->recipient_name }}</strong>@endif
                            @if($order->address)<p>{{ $order->address }}</p>@endif
                            @php $cityLine = collect([$order->cap, $order->city?->name, $order->city?->province, $order->city?->region])->filter()->implode(', '); @endphp
                            @if($cityLine)<p>{{ $cityLine }}</p>@endif
                            @if($order->note)<p>{{ $order->note }}</p>@endif
                            @if($order->phone)<p><i class="fas fa-phone" aria-hidden="true"></i>{{ $order->phone }}</p>@endif
                        </div>
                    </div>
                </section>
            </div>

            <div class="f19-od-column">
                <section class="f19-od-card f19-od-summary" aria-labelledby="f19-od-summary-title">
                    <h2 id="f19-od-summary-title">Riepilogo ordine</h2>
                    <dl>
                        <div><dt>Subtotale</dt><dd>{{ $money($order->subtotal) }}</dd></div>
                        <div><dt>IVA</dt><dd>{{ $money($order->total_vat) }}</dd></div>
                        <div><dt>Spese di spedizione</dt><dd>{{ $money($order->shipping_cost) }}</dd></div>
                        @if(\App\Services\F19OrderBalance::codFee($order,$orderBalance)>0)
                            <div><dt>Contrassegno</dt><dd>{{ $money(\App\Services\F19OrderBalance::codFee($order,$orderBalance)/100) }}</dd></div>
                        @endif
                        @if($order->couponDiscount && $order->coupon_id)
                            <div class="f19-od-summary-discount"><dt>Coupon</dt><dd>- {{ $money($order->couponDiscount) }}</dd></div>
                        @endif
                        <div class="f19-od-summary-total"><dt>Totale</dt><dd>{{ $money($order->total) }}</dd></div>
                    </dl>
                    <div class="f19-od-payment">
                        <div class="f19-od-payment-icon"><i class="{{ $orderPayment[1] }}" aria-hidden="true"></i></div>
                        <div><small>Metodo di pagamento</small><strong>{{ $orderBalance && $orderBalance->kind==='credit_checkout' ? ($orderBalance->due_cents?'Credito + '.\App\Services\F19OrderBalance::checkoutMethodLabel($orderBalance):'Credito Farmacia19') : ($orderBalance && $orderBalance->kind==='amendment' && $orderBalance->status==='due' && !($orderBalance->selected_payment_method??null) ? 'Da scegliere' : $orderPayment[0]) }}</strong></div>
                    </div>
                </section>
                @include('auth.f19-order-balance')
            </div>
        </div>
    </div>

    @if($canEditReturnTracking)
        <div class="modal fade" id="userModal" tabindex="-1" aria-labelledby="userModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form action="{{ asset('/refund-request/tracking/' . optional($order->returns->first())->token) }}" id="myForm" method="POST">
                        @csrf
                        <div class="modal-header">
                            <h5 class="modal-title" id="userModalLabel">Aggiungi o modifica tracciamento del reso</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Chiudi"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label" for="f19-return-tracking">Codice tracciamento</label>
                                <input type="text" name="tracking" id="f19-return-tracking" class="form-control" required value="{{ $order->returns->first()->tracking_refund ?? '' }}">
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Chiudi</button>
                            <button type="submit" class="btn btn-primary" id="confirmSubmit">Salva</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</main>
@endsection
