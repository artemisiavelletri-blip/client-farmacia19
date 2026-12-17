@extends('main')

@section('content')
<style>
.f19-doctor-report-tools{margin:14px 0;padding:14px 16px;border:1px solid var(--bs-border-color,#dee2e6);border-radius:12px;background:var(--bs-body-bg,#fff);display:flex;align-items:flex-end;justify-content:space-between;gap:14px;flex-wrap:wrap}
.f19-doctor-report-form{display:flex;align-items:flex-end;flex-wrap:wrap;gap:10px}
.f19-doctor-report-form label{display:block;font-size:.82rem;font-weight:600;margin-bottom:4px}
.f19-doctor-report-form input{min-height:38px;min-width:145px}
.f19-doctor-report-form .btn,.f19-doctor-print-btn{min-height:38px}
.f19-doctor-report-period{font-size:.875rem;color:var(--bs-secondary-color,#64748b);margin:7px 0 0}
.f19-doctor-print-btn{display:inline-flex;align-items:center;justify-content:center;gap:7px}
@media(max-width:576px){.f19-doctor-report-form{width:100%}.f19-doctor-date{flex:1;min-width:130px}.f19-doctor-report-form input{min-width:0;width:100%}.f19-doctor-print-btn{width:100%}.f19-doctor-report-form .btn{width:100%}}

.f19-settle-panel{margin:14px 0;padding:16px;border:1px solid var(--bs-border-color,#dee2e6);border-radius:12px;background:var(--bs-body-bg,#fff)}
.f19-settle-kpis{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin-bottom:14px}
.f19-settle-kpi{padding:13px;border:1px solid var(--bs-border-color,#dee2e6);border-radius:9px}
.f19-settle-kpi span{display:block;color:var(--bs-secondary-color,#64748b);font-size:.8rem}
.f19-settle-kpi strong{display:block;font-size:1.55rem;font-weight:700;line-height:1.25}
.f19-settle-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.f19-settle-state{font-size:.78rem;font-weight:600;padding:5px 9px;border-radius:20px;white-space:nowrap;display:inline-block}
.f19-settle-paid{background:#e5f5e9;color:#14642e}.f19-settle-unpaid{background:#fff1d8;color:#825300}.f19-settle-zero{background:#eee;color:#555}
.f19-settle-order{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.f19-settle-order input{width:18px;height:18px;cursor:pointer}
.f19-settle-order small{display:block;color:var(--bs-secondary-color,#64748b)}
.f19-settle-dialog{width:min(440px,calc(100% - 24px));max-height:90vh;overflow:auto;border:1px solid #d6dbe0;border-radius:14px;padding:22px;background:var(--bs-body-bg,#fff);color:var(--bs-body-color,#222)}
.f19-settle-dialog::backdrop{background:#0007}
.f19-settle-dialog label{display:block;font-weight:600;font-size:.86rem;margin:10px 0 4px}
@media(max-width:576px){.f19-settle-kpis{grid-template-columns:1fr}.f19-settle-actions .btn{flex-grow:1}}
</style>
	<main class="main-content">
	  	<section class="content-section f19-page-detail f19-doctor-detail">
    		<div class="f19-doctor-header">
    			<div class="f19-doctor-name">
    				<h3>{{$doctor->name . ' ' . $doctor->surname}}</h3>
    			</div>
    			<div class="f19-doctor-period">
    				<a href="{{ route('doctorsview', ['id' => $doctor->token,'type' => 'day', 'payment' => $payment]) }}" class="btn btn-sm {{ $type == 'day' ? 'btn-primary' : 'btn-light' }}">Giornaliero</a>
    				<a href="{{ route('doctorsview', ['id' => $doctor->token,'type' => 'week', 'payment' => $payment]) }}" class="btn btn-sm {{ $type == 'week' ? 'btn-primary' : 'btn-light' }}">Settimanale</a>
    				<a href="{{ route('doctorsview', ['id' => $doctor->token,'type' => 'month', 'payment' => $payment]) }}" class="btn btn-sm {{ $type == 'month' ? 'btn-primary' : 'btn-light' }}">Mensile</a>
    				<a href="{{ route('doctorsview', ['id' => $doctor->token,'type' => 'year', 'payment' => $payment]) }}" class="btn btn-sm {{ $type == 'year' ? 'btn-primary' : 'btn-light' }}">Annuale</a>
    				<a href="{{ route('doctorsview', ['id' => $doctor->token,'type' => 'tot', 'payment' => $payment]) }}" class="btn btn-sm {{ $type == 'tot' ? 'btn-primary' : 'btn-light' }}">Totale</a>
                    @if($type === 'custom')<span class="btn btn-sm btn-primary" aria-current="true">Personalizzato</span>@endif
    			</div>
    		</div>
      		<div class="f19-doctor-report-tools">
                <div>
                    <form method="GET" action="{{ route('doctorsview', ['id' => $doctor->token]) }}" class="f19-doctor-report-form">
                        <input type="hidden" name="type" value="custom">
                        <input type="hidden" name="payment" value="{{ $payment }}">
                        <div class="f19-doctor-date"><label for="doctor-from">Dal</label><input id="doctor-from" type="date" name="from" required class="form-control" value="{{ is_string(old('from')) ? old('from') : $from }}"></div>
                        <div class="f19-doctor-date"><label for="doctor-to">Al</label><input id="doctor-to" type="date" name="to" required class="form-control" value="{{ is_string(old('to')) ? old('to') : $to }}"></div>
                        <button class="btn btn-outline-primary" type="submit">Applica periodo</button>
                    </form>
                    <p class="f19-doctor-report-period">Periodo visualizzato: <strong>{{ $periodLabel }}</strong></p>
                    @if($errors->has('from') || $errors->has('to') || $errors->has('type') || $errors->has('print'))
                        <div role="alert" class="text-danger mt-2 small">{{ $errors->first('from') ?: ($errors->first('to') ?: ($errors->first('type') ?: $errors->first('print'))) }}</div>
                    @endif
                </div>
                <a class="btn btn-primary f19-doctor-print-btn" href="{{ route('doctorsview', ['id' => $doctor->token] + ($from ? ['type' => 'custom', 'from' => $from, 'to' => $to] : ['type' => 'tot']) + ['print' => 1, 'payment' => $payment]) }}" target="_blank" rel="noopener">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v7H6zM17 12h1"/></svg>
                    Stampa venduto
                </a>
            </div>
            @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
            @if($errors->any())<div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
            <section class="f19-settle-panel">
                <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap mb-3">
                    <div><h5 class="mb-1">Liquidazioni medico</h5><small class="text-muted">Riepilogo di tutte le vendite del periodo {{ $periodLabel }}, indipendentemente dal filtro sottostante.</small></div>
                    <div class="d-flex gap-2 flex-wrap"><a class="btn btn-outline-primary" href="{{ route('doctorsview', ['id' => $doctor->token, 'retroactive' => 1]) }}">Ricalcola commissioni</a><a class="btn btn-outline-secondary" href="{{ route('doctorssettlements', ['id' => $doctor->token]) }}">Storico liquidazioni</a></div>
                </div>
                <div class="f19-settle-kpis">
                    <div class="f19-settle-kpi"><span>Commissioni maturate</span><strong>€ {{ number_format($periodMatured, 2, ',', '.') }}</strong></div>
                    <div class="f19-settle-kpi"><span>Già pagate</span><strong class="text-success">€ {{ number_format($periodPaid, 2, ',', '.') }}</strong></div>
                    <div class="f19-settle-kpi"><span>Da pagare</span><strong>€ {{ number_format($periodDue, 2, ',', '.') }}</strong></div>
                </div>
                @if($mismatch)<div class="alert alert-warning">Alcune commissioni sono variate dopo la registrazione: il pagato conserva l'importo originale. Controllare le liquidazioni prima di procedere.</div>@endif
                <div class="f19-settle-actions">
                    @foreach(['all' => 'Tutte', 'unpaid' => 'Da pagare', 'paid' => 'Pagate'] as $value => $label)
                        <a class="btn btn-sm {{ $payment === $value ? 'btn-primary' : 'btn-outline-secondary' }}" href="{{ route('doctorsview', ['id' => $doctor->token] + array_merge($filters, ['payment' => $value])) }}" @if($payment === $value) aria-current="true" @endif>{{ $label }}</a>
                    @endforeach
                    @if($payment !== 'paid')
                        <button class="btn btn-success ms-md-auto" type="button" id="settle-all" data-count="{{ $dueCount }}" data-cents="{{ $dueCents }}" @disabled(!$dueCount)>Liquida tutte ({{ $dueCount }})</button>
                    @endif
                </div>
            </section>
            <div class="feature-grid feature-grid-4 mt-15">
      			<div class="feature-card" style="background-color: #e7edff;">
          			<div class="feature-icon">
            			<svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" stroke="#0000" width="27" height="27"><g id="SVGRepo_bgCarrier" stroke-width="0"></g><g id="SVGRepo_tracerCarrier" stroke-linecap="round" stroke-linejoin="round"></g><g id="SVGRepo_iconCarrier"> <path class="st0" fill-rule="evenodd" clip-rule="evenodd" d="M12.3714 0.571408L12 0.422852L11.6286 0.571408L1.62861 4.57141L1 4.82285V5.49988V18.4999V19.1769L1.62861 19.4284L11.6286 23.4284L12 23.5769L12.3714 23.4284L22.3714 19.4284L23 19.1769V18.4999V5.49988V4.82285L22.3714 4.57141L12.3714 0.571408ZM3 6.97692V17.8229L11 21.0229V10.1769L3 6.97692ZM13 10.1769V21.0229L21 17.8229V6.97692L13 10.1769ZM19.3074 5.49988L12 2.57692L9.94258 3.39988L17.25 6.32285L19.3074 5.49988ZM4.69258 5.49988L7.25 4.47692L14.5574 7.39988L12 8.42285L4.69258 5.49988Z"></path> </g></svg>
          			</div>

          			<h3 class="feature-title">Pezzi Venduti</h3>
          			<h1>{{$totalPrescriber}}</h1>
        		</div>
      			<div class="feature-card" style="background-color: #fff1e7;">
          			<div class="feature-icon">
            			<svg height="800px" width="800px" version="1.1" id="_x32_" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 512 512"  xml:space="preserve">
							<style type="text/css">
								.st0{fill:#000000;}
							</style>
							<g>
								<path class="st0" d="M311.069,130.515c-0.963-5.641-5.851-9.768-11.578-9.768H35.43c-7.61,0-13.772,6.169-13.772,13.765 c0,7.61,6.162,13.772,13.772,13.772h64.263c7.61,0,13.772,6.17,13.772,13.773c0,7.603-6.162,13.772-13.772,13.772H13.772	C6.169,175.829,0,181.998,0,189.601c0,7.603,6.169,13.764,13.772,13.764h117.114c6.72,0,12.172,5.46,12.172,12.18	c0,6.72-5.452,12.172-12.172,12.172H68.665c-7.61,0-13.772,6.17-13.772,13.773c0,7.602,6.162,13.772,13.772,13.772h45.857	c6.726,0,12.179,5.452,12.179,12.172c0,6.719-5.453,12.172-12.179,12.172H51.215c-7.61,0-13.772,6.169-13.772,13.772	c0,7.603,6.162,13.772,13.772,13.772h87.014l5.488,31.042h31.52c-1.854,4.504-2.911,9.421-2.911,14.598	c0,21.245,17.218,38.464,38.464,38.464c21.237,0,38.456-17.219,38.456-38.464c0-5.177-1.057-10.094-2.911-14.598h100.04		L311.069,130.515z M227.342,352.789c0,9.146-7.407,16.553-16.553,16.553c-9.152,0-16.56-7.407-16.56-16.553		c0-6.364,3.627-11.824,8.892-14.598h15.329C223.714,340.965,227.342,346.424,227.342,352.789z"/>
								<path class="st0" d="M511.598,314.072l-15.799-77.941l-57.689-88.759H333.074l32.534,190.819h38.42 c-1.846,4.504-2.904,9.421-2.904,14.598c0,21.245,17.219,38.464,38.456,38.464c21.246,0,38.464-17.219,38.464-38.464		c0-5.177-1.057-10.094-2.91-14.598h16.741c6.039,0,11.759-2.708,15.582-7.386C511.273,326.136,512.8,319.988,511.598,314.072z M392.529,182.882h26.314l34.162,52.547h-51.512L392.529,182.882z M456.14,352.789c0,9.146-7.407,16.553-16.56,16.553 c-9.138,0-16.552-7.407-16.552-16.553c0-6.364,3.635-11.824,8.892-14.598h15.329C452.513,340.965,456.14,346.424,456.14,352.789z"/>
							</g>
						</svg>
          			</div>
          			<h3 class="feature-title">Numero Ordini</h3>
          			<h1>{{ $orderCount }}</h1>
        		</div>

        		<div class="feature-card" style="background-color: #ffe7ef;">
          			<div class="feature-icon">
            			<svg width="800px" height="800px" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
							<path d="M19 7.11111C17.775 5.21864 15.8556 4 13.6979 4C9.99875 4 7 7.58172 7 12C7 16.4183 9.99875 20 13.6979 20C15.8556 20 17.775 18.7814 19 16.8889M5 10H14M5 14H14" stroke="#000000" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
						</svg>
          			</div>
          			<h3 class="feature-title">Guadagno medico · {{ $paymentLabel }}</h3>
          			<h1>€{{ number_format($totalCommission, 2, ',', '.') }}</h1>
        		</div>

        		<div class="feature-card" style="background-color: #e7ffe7;">
          			<div class="feature-icon">
            			<svg width="800px" height="800px" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
							<path d="M19 5L5 19" stroke="#000000" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
							<path d="M7 10C8.65685 10 10 8.65685 10 7C10 5.34315 8.65685 4 7 4C5.34315 4 4 5.34315 4 7C4 8.65685 5.34315 10 7 10Z" stroke="#000000" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
							<path d="M17 20C18.6569 20 20 18.6569 20 17C20 15.3431 18.6569 14 17 14C15.3431 14 14 15.3431 14 17C14 18.6569 15.3431 20 17 20Z" stroke="#000000" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
						</svg>
          			</div>
          			<h3 class="feature-title">Commissione generale</h3>
          			<h1>{{ number_format($doctor->percentage, 2) }}%</h1>
        		</div>
      		</div>
            <div class="feature-card mt-15 f19-sales-panel">
                <header class="f19-sales-heading"><span class="f19-sales-symbol" aria-hidden="true">↗</span><div><h3>Prodotti Venduti</h3><p>Dettaglio delle vendite e delle commissioni per ordine · {{ $paymentLabel }}</p></div></header>
                @if($payment !== 'paid')
                <div class="f19-settle-actions mb-3">
                    <label class="d-inline-flex align-items-center gap-2"><input type="checkbox" class="form-check-input m-0" id="settle-select-page"> Seleziona ordini della pagina</label>
                    <button class="btn btn-success btn-sm" type="button" id="settle-selected" disabled>Liquida selezionate</button><span class="text-muted small" id="settle-selected-total" aria-live="polite"></span>
                </div>
                @endif
                <div class="f19-sales-list">
                    @forelse($orders as $order)
                        <article class="f19-sale">
                            <header class="f19-sale-header">
                                <div class="f19-settle-order">
                                    @if($order->settlementStatus === 'unpaid')
                                        <input type="checkbox" class="form-check-input m-0 f19-settle-check" name="order_ids[]" value="{{ $order->id }}" form="settlement-form" data-cents="{{ $order->dueCents }}" aria-label="Seleziona ordine {{ $order->order_number }}">
                                    @endif
                                    <div><span class="f19-sale-label">Ordine</span><a href="/orders/view/{{ $order->order_number }}">#{{ $order->order_number }}</a></div>
                                    @if($order->settlement)
                                        <div><span class="f19-settle-state f19-settle-paid">Già pagato · € {{ number_format($order->paidCents / 100, 2, ',', '.') }}</span><small>{{ $order->settlement->payment_count }} liquidazioni · Ultimo pagamento {{ \Illuminate\Support\Carbon::parse($order->settlement->paid_on)->format('d/m/Y') }}</small></div>
                                    @endif
                                    @if($order->dueCents > 0)
                                        <span class="f19-settle-state f19-settle-unpaid">{{ $order->settlement ? 'Integrazione' : 'Da pagare' }} · € {{ number_format($order->dueCents / 100, 2, ',', '.') }}</span>
                                    @elseif($order->settlement && $order->paidCents !== $order->commissionCents)
                                        <span class="f19-settle-state f19-settle-unpaid">Verificare importo</span>
                                    @elseif(!$order->settlement)
                                        <span class="f19-settle-state f19-settle-zero">Nessun compenso</span>
                                    @endif
                                </div>
                                <time>{{ $order->created_at->translatedFormat('d F Y') }}</time>
                            </header>
                            <div class="f19-sale-products">
                                @foreach($order->validProducts as $product)
                                    <div class="f19-sale-product">
                                        <div class="f19-sale-name"><span class="f19-sale-label">Prodotto</span><strong>{{ $product['product_name'] }}</strong></div>
                                        <div><span class="f19-sale-label">Prezzo netto unitario</span><strong>{{ number_format($product['discounted_price'], 2, ',', '.') }} €</strong></div>
                                        <div><span class="f19-sale-label">Quantità</span><strong>{{ $product['quantity'] }}</strong></div>
                                        <div><span class="f19-sale-label">Percentuale</span><strong>{{ $product['percentage'] }}%</strong></div>
                                        <div class="f19-sale-gain"><span class="f19-sale-label">Guadagno medico</span><strong>{{ number_format($product['total_gain'], 2) }} €</strong></div>
                                    </div>
                                @endforeach
                            </div>
                        </article>
                    @empty
                        <p class="text-muted p-3 mb-0">Nessuna vendita nel periodo selezionato.</p>
                    @endforelse
                </div>

				{{-- Link paginazione --}}
				{{ $orders->links('pagination::bootstrap-5') }}
    		</div>
    		<div class="feature-card mt-15">
				<h3>{{ $doctor->commission_all_products ? "Tutti i Prodotti" : "Prodotti Associati" }}</h3>

				<div class="mt-15">
					<div class="d-none d-md-block">
                        <div class="f19-table-scroll"><table class="table" style="width:100%">
                            <thead>
                                <tr>
                                    <th>Nome</th>
                                    <th>Prezzo Attuale</th>
                                    <th>Quantità nel periodo</th>
                                    <th>Guadagno nel periodo</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($products as $product)
                                    <tr>
                                        <td>{{ $product->name }}</td>
                                        <td>
                                            @if($product->discountPrice > 0)
                                                € {{ number_format($product->discountPrice, 2, '.', '') }}
                                            @else
                                                € {{ number_format($product->price, 2, '.', '') }}
                                            @endif
                                        </td>
                                        <td>{{ $catalogStats->get($product->id)['quantity'] ?? 0 }}</td>
                                        <td>€ {{ number_format($catalogStats->get($product->id)['gain'] ?? 0, 2, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table></div>
                        {{ $products->links('pagination::bootstrap-5') }}
                    </div>
                    <div class="d-block d-md-none mt-15">
					    @foreach($products as $product)
					        <div class="card mb-3">
					            <div class="card-body">
					                <p><b>Nome:</b> {{ $product->name }}</p>
					                <p><b>Prezzo Attuale:</b>
					                	@if($product->discountPrice > 0)
                                            € {{ number_format($product->discountPrice, 2, '.', '') }}
                                        @else
                                            € {{ number_format($product->price, 2, '.', '') }}
                                        @endif
                                    </p>
					                <p><b>Quantità nel periodo:</b> {{ $catalogStats->get($product->id)['quantity'] ?? 0 }}</p>
					                <p><b>Guadagno nel periodo:</b> € {{ number_format($catalogStats->get($product->id)['gain'] ?? 0, 2, ',', '.') }}</p>
					            </div>
					        </div>
					    @endforeach
					    {{ $products->links('pagination::bootstrap-5') }}
					</div>
				</div>
    		</div>
		</section>
        <dialog id="settlement-dialog" class="f19-settle-dialog">
            <h4 class="mb-2">Registra liquidazione</h4>
            <p id="settle-confirm-total" class="fw-semibold mb-2"></p>
            <p class="text-muted small">Registra solo un pagamento già effettuato. Verifica incassi e resi degli ordini: questa operazione non esegue un bonifico.</p>
            <form method="POST" id="settlement-form" action="{{ route('doctorssettlements.store', ['id' => $doctor->token]) }}">
                @csrf
                <input type="hidden" name="mode" id="settle-mode">
                <input type="hidden" name="from" value="{{ $from }}">
                <input type="hidden" name="to" value="{{ $to }}">
                <input type="hidden" name="fingerprint" value="{{ $bulkFingerprint }}">
                <input type="hidden" name="expected_count" id="settle-count">
                <input type="hidden" name="expected_cents" id="settle-cents">
                <label for="settle-paid-on">Data pagamento</label>
                <input class="form-control" type="date" name="paid_on" id="settle-paid-on" required max="{{ today()->toDateString() }}" value="{{ today()->toDateString() }}">
                <label for="settle-notes">Note (facoltative)</label>
                <textarea class="form-control" name="notes" id="settle-notes" maxlength="2000" rows="3" placeholder="Eventuali riferimenti o note"></textarea>
                <div class="d-flex justify-content-end gap-2 mt-3">
                    <button class="btn btn-outline-secondary" type="button" id="settle-cancel">Annulla</button>
                    <button class="btn btn-success" type="submit" id="settle-submit">Conferma liquidazione</button>
                </div>
            </form>
        </dialog>
        <script>
        document.addEventListener('DOMContentLoaded',()=>{
            const byId=id=>document.getElementById(id);
            const checks=[...document.querySelectorAll('.f19-settle-check')], selectPage=byId('settle-select-page');
            const selectedButton=byId('settle-selected'), allButton=byId('settle-all');
            const dialog=byId('settlement-dialog'), form=byId('settlement-form');
            const euro=cents=>(cents/100).toLocaleString('it-IT',{style:'currency',currency:'EUR'});
            function selection(){const chosen=checks.filter(c=>c.checked);return {count:chosen.length,cents:chosen.reduce((n,c)=>n+Number(c.dataset.cents),0)};}
            function refresh(){
                const data=selection();
                if(selectPage){selectPage.disabled=!checks.length;selectPage.checked=checks.length>0&&data.count===checks.length;selectPage.indeterminate=data.count>0&&data.count<checks.length;}
                if(selectedButton){selectedButton.disabled=!data.count;byId('settle-selected-total').textContent=data.count?data.count+' ordini · '+euro(data.cents):'';}
            }
            function open(mode,count,cents){
                if(!count||!cents)return;
                byId('settle-mode').value=mode;byId('settle-count').value=count;byId('settle-cents').value=cents;
                byId('settle-confirm-total').textContent=count+' ordini · '+euro(cents);
                dialog.showModal();
            }
            checks.forEach(c=>c.addEventListener('change',refresh));
            if(selectPage)selectPage.addEventListener('change',()=>{checks.forEach(c=>c.checked=selectPage.checked);refresh();});
            if(selectedButton)selectedButton.addEventListener('click',()=>{const data=selection();open('selected',data.count,data.cents);});
            if(allButton)allButton.addEventListener('click',()=>open('period',Number(allButton.dataset.count),Number(allButton.dataset.cents)));
            byId('settle-cancel').addEventListener('click',()=>dialog.close());
            form.addEventListener('submit',()=>{byId('settle-submit').disabled=true;});
            refresh();
        });
        </script>
    </main>
@endsection