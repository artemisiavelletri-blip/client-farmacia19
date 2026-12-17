@extends('main')
@section('content')
<style>
.f19-retro{max-width:1220px;margin:auto}.f19-retro-card{background:var(--bs-body-bg,#fff);border:1px solid var(--bs-border-color,#dee2e6);border-radius:14px;padding:20px;margin-bottom:16px}.f19-retro-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px;align-items:end}.f19-retro-grid label{font-size:.85rem;font-weight:600;margin-bottom:5px}.f19-retro-kpi{padding:14px;background:var(--bs-tertiary-bg,#f5f7fa);border-radius:10px}.f19-retro-kpi strong{display:block;font-size:1.45rem}.f19-retro-kpi small{display:block;color:var(--bs-secondary-color,#64748b)}.f19-retro .table td{vertical-align:middle}.f19-retro [hidden]{display:none!important}.f19-retro .table-responsive{max-height:480px;overflow:auto}.f19-retro th{position:sticky;top:0;background:var(--bs-body-bg,#fff);z-index:1}@media(max-width:600px){.f19-retro-card{padding:14px}.f19-retro-grid{grid-template-columns:1fr}}
</style>
<main class="main-content"><section class="content-section f19-retro">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div><h3 class="mb-1">Ricalcola commissioni</h3><span class="text-muted">{{ $doctor->name }} {{ $doctor->surname }} · {{ $doctor->token }}</span></div>
        <a href="{{ route('doctorsview',['id'=>$doctor->token]) }}" class="btn btn-outline-secondary">Torna alle statistiche</a>
    </div>
    @if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
    <div class="f19-retro-card">
        <h5>Periodo e prodotti</h5><p class="text-muted small">Seleziona le vendite attribuite a questo medico. Non vengono modificati prezzi, sconti del cliente o liquidazioni registrate.</p>
        <form method="get" action="{{ route('doctorsview',['id'=>$doctor->token]) }}">
            <input type="hidden" name="retroactive" value="1"><input type="hidden" name="preview" value="1">
            <div class="f19-retro-grid">
                <div><label for="retro-from">Dal</label><input id="retro-from" class="form-control" type="date" name="from" required value="{{ old('from',$data['from']) }}"></div>
                <div><label for="retro-to">Al</label><input id="retro-to" class="form-control" type="date" name="to" required max="{{ today()->toDateString() }}" value="{{ old('to',$data['to']) }}"></div>
                <div><label for="retro-scope">Ambito</label><select class="form-select" id="retro-scope" name="scope">@foreach(['brand'=>'Brand','product'=>'Singolo prodotto','all'=>'Tutti i prodotti'] as $value=>$label)<option value="{{ $value }}" @selected(old('scope',$data['scope'])===$value)>{{ $label }}</option>@endforeach</select></div>
                <div id="retro-brand-box"><label for="retro-brand">Brand</label><select id="retro-brand" name="brand_id" class="form-select"><option value="">Seleziona brand</option>@foreach($brands as $brand)<option value="{{ $brand->id }}" @selected((string)old('brand_id',$data['brand_id']??'')===(string)$brand->id)>{{ $brand->name }}</option>@endforeach</select></div>
                <div id="retro-product-box"><label for="retro-product">Prodotto venduto</label><select id="retro-product" name="product_id" class="form-select"><option value="">Seleziona prodotto</option>@foreach($products as $product)<option value="{{ $product->id }}" @selected((string)old('product_id',$data['product_id']??'')===(string)$product->id)>{{ $product->name }}</option>@endforeach</select></div>
                <div><label for="retro-rate">Nuova commissione %</label><input id="retro-rate" class="form-control" name="rate" type="number" step=".01" min="0" max="100" required value="{{ old('rate',$data['rate']) }}"></div>
                <div><label for="retro-payments">Liquidazioni</label><select id="retro-payments" class="form-select" name="payments"><option value="unpaid" @selected(old('payments',$data['payments'])==='unpaid')>Solo ordini mai liquidati</option><option value="all" @selected(old('payments',$data['payments'])==='all')>Includi già pagati (integrazione)</option></select></div>
                <button class="btn btn-primary" type="submit">Calcola anteprima</button>
            </div>
        </form>
        <p class="text-muted small mt-3 mb-0">I brand sono individuati dal catalogo attuale; i netti già registrati mantengono la base storica. I casi non ricostruibili vengono esclusi.</p>
    </div>
    @if($preview)
        @php($s=$preview['summary'])
        <div class="f19-retro-card">
            <div class="d-flex justify-content-between gap-2 flex-wrap mb-3"><h5 class="mb-0">Anteprima · {{ count($preview['rows']) }} righe / {{ $s['orders'] }} ordini</h5><span class="badge bg-secondary">{{ number_format($data['rate'],2,',','.') }}%</span></div>
            <div class="f19-retro-grid mb-3">
                @foreach(['net'=>'Venduto netto interessato','old'=>'Commissione precedente','new'=>'Nuova commissione','paid'=>'Già pagato (ordini interessati)','old_due'=>'Da pagare prima','new_due'=>'Da pagare dopo'] as $key=>$label)
                    <div class="f19-retro-kpi"><small>{{ $label }}</small><strong>€ {{ number_format($s[$key]/100,2,',','.') }}</strong></div>
                @endforeach
            </div>
            <p class="fw-semibold">Differenza commissioni: € {{ number_format(($s['new']-$s['old'])/100,2,',','.') }}</p>
            @if($preview['rows'])
                <div class="table-responsive"><table class="table table-sm"><thead><tr><th>Ordine</th><th>Prodotto</th><th>Netto</th><th>Prima</th><th>Dopo</th><th>Differenza</th></tr></thead><tbody>
                    @foreach($preview['rows'] as $row)<tr><td>#{{ $row['order_number'] }}</td><td>{{ $row['product_name'] }}<br><small class="text-muted">{{ $row['net_source']==='snapshot'?'Netto storico':'Netto ricostruito' }}</small></td><td>€ {{ number_format($row['new_net'],2,',','.') }}</td><td>€ {{ number_format($row['old_cents']/100,2,',','.') }}</td><td>€ {{ number_format($row['new_cents']/100,2,',','.') }}</td><td>€ {{ number_format(($row['new_cents']-$row['old_cents'])/100,2,',','.') }}</td></tr>@endforeach
                </tbody></table></div>
                <form method="post" action="{{ route('doctorssettlements.store',['id'=>$doctor->token]) }}" class="mt-3" id="retro-confirm-form">
                    @csrf
                    <input type="hidden" name="action" value="retroactive"><input type="hidden" name="fingerprint" value="{{ $preview['fingerprint'] }}">
                    @foreach($data as $key=>$value)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endforeach
                    <label class="d-flex align-items-center gap-2 mb-3"><input type="checkbox" name="confirm_recalc" value="1" required class="form-check-input m-0"> Confermo il ricalcolo delle sole righe mostrate.</label>
                    <button class="btn btn-success" id="retro-confirm" type="submit">Conferma ricalcolo</button>
                </form>
            @else<p class="text-muted">Nessuna commissione da aggiornare per questi criteri.</p>@endif
            @if($preview['skipped'])
                <details class="mt-3"><summary class="text-warning fw-semibold">{{ count($preview['skipped']) }} casi esclusi da verificare</summary><div class="table-responsive mt-2"><table class="table table-sm"><thead><tr><th>Ordine</th><th>Prodotto</th><th>Motivo</th></tr></thead><tbody>@foreach($preview['skipped'] as $row)<tr><td>#{{ $row['order'] }}</td><td>{{ $row['product'] }}</td><td>{{ $row['reason'] }}</td></tr>@endforeach</tbody></table></div></details>
            @endif
        </div>
    @endif
    <div class="f19-retro-card"><h5>Storico ricalcoli</h5><div class="table-responsive"><table class="table table-sm"><thead><tr><th>Data</th><th>Periodo / ambito</th><th>Percentuale</th><th>Righe</th><th>Differenza</th></tr></thead><tbody>@forelse($history as $batch)<tr><td>{{ \Illuminate\Support\Carbon::parse($batch->created_at)->format('d/m/Y H:i') }}</td><td>{{ \Illuminate\Support\Carbon::parse($batch->period_from)->format('d/m/Y') }} – {{ \Illuminate\Support\Carbon::parse($batch->period_to)->format('d/m/Y') }}<br><small>{{ $batch->scope==='brand' ? ($brands->firstWhere('id',$batch->scope_id)?->name ?? 'Brand #'.$batch->scope_id) : ($batch->scope==='product' ? ($products->firstWhere('id',$batch->scope_id)?->name ?? 'Prodotto #'.$batch->scope_id) : 'Tutti i prodotti') }}</small></td><td>{{ number_format($batch->rate,2,',','.') }}%</td><td>{{ $batch->lines }}</td><td>€ {{ number_format($batch->delta/100,2,',','.') }}</td></tr>@empty<tr><td colspan="5" class="text-muted">Nessun ricalcolo registrato.</td></tr>@endforelse</tbody></table></div></div>
</section></main>
<script>
document.addEventListener('DOMContentLoaded',()=>{
    const scope=document.getElementById('retro-scope');
    const sync=()=>{['brand','product'].forEach(kind=>{const box=document.getElementById('retro-'+kind+'-box'),input=document.getElementById('retro-'+kind);const show=scope.value===kind;box.hidden=!show;input.disabled=!show;input.required=show;});};
    scope.addEventListener('change',sync);sync();
    document.getElementById('retro-confirm-form')?.addEventListener('submit',()=>{document.getElementById('retro-confirm').disabled=true;});
});
</script>
@endsection
