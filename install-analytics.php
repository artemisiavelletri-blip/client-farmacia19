<?php
// Run from the Laravel client's root. Only small targeted edits; never replaces search logic.
$root=__DIR__;
$edits=[];
function edit($file,$fn) {
    global $root,$edits;
    $path=$root.'/'.$file;
    if (!is_file($path)) throw new RuntimeException("File mancante: $file");
    $old=file_get_contents($path); $new=$fn($old);
    if ($old!==$new) $edits[$path]=[$old,$new];
}
function once($s,$needle,$replacement,$marker) {
    if (str_contains($s,$marker)) return $s;
    if (substr_count($s,$needle)!==1) throw new RuntimeException("Punto di integrazione non univoco: $needle");
    return str_replace($needle,$replacement,$s);
}
function appendRequire($s,$name) {
    $line="require __DIR__.'/{$name}';";
    if (str_contains($s,$line)) return $s;
    if (str_ends_with(trim($s),'?>')) return substr(rtrim($s),0,-2)."\n".$line."\n";
    return rtrim($s)."\n\n".$line."\n";
}
try {
    edit('app/Http/Controllers/ProductController.php',function($s){
        if (preg_match('/ProductView::|product_views|->productViews\(/i',$s)) throw new RuntimeException('Contatore individuale precedente rilevato: serve revisione manuale.');
        return once($s,"\$product->increment('views_count');",'// F19_ANALYTICS: conteggio asincrono con consenso, nessuna scrittura in questa richiesta.','// F19_ANALYTICS:');
    });
    edit('routes/api.php',fn($s)=>appendRequire($s,'f19-analytics-api.php'));
    edit('routes/console.php',fn($s)=>appendRequire($s,'f19-analytics-console.php'));
    edit('resources/views/partials/f19-cookie-head.blade.php',fn($s)=>str_contains($s,'f19-anonymous-statistics.js')?$s:rtrim($s)."\n".'@if(config(\'f19-analytics.enabled\'))<script defer src="{{ asset(\'js/f19-anonymous-statistics.js\') }}?v=1"></script>@endif'."\n");
    edit('resources/views/products/shop-single.blade.php',fn($s)=>once($s,"@section('content')","@section('content')\n    @include('partials.f19-stat-event', ['event'=>'view', 'id'=>\$product->id])",'partials.f19-stat-event'));
    edit('resources/views/products/shop-search.blade.php',fn($s)=>once($s,"@section('content')","@section('content')\n    @if(config('f19-analytics.enabled') && is_string(request('search')) && trim(request('search')) !== '' && (int)request('page',1) === 1 && !request()->ajax() && method_exists(\$products,'total'))\n        @include('partials.f19-stat-event', ['event'=>'search','term'=>\\App\\Services\\F19AnonymousStatistics::term(request('search')),'zero'=>\$products->total()===0])\n    @endif",'partials.f19-stat-event'));
    edit('resources/views/partials/f19-cookie-banner.blade.php',fn($s)=>once($s,'Misurazione facoltativa delle visite.','Misurazione facoltativa di consultazioni, ricerche e aggiunte al carrello, tramite contatori aggregati e senza cronologia individuale.','tramite contatori aggregati'));
    edit('resources/views/partials/f19-cookie-policy.blade.php',fn($s)=>once($s,'Le visualizzazioni dei prodotti sono conteggiate in forma aggregata, senza creare un nuovo storico di consultazione per utente o sessione.','Se autorizzi le statistiche facoltative, Farmacia19 raccoglie contatori di consultazioni, ricerche e aggiunte al carrello, per giorno e canale. Il sistema non conserva account, identificativi di dispositivo, sessioni o testo libero delle ricerche nelle statistiche. Le misurazioni sono salvate in blocco sul server. Puoi revocare la scelta in qualsiasi momento.','contatori di consultazioni, ricerche e aggiunte al carrello'));
    edit('config/f19-cookies.php',function($s){
        if (str_contains($s,'f19-anonymous-v1')) return $s;
        $new=preg_replace("/('version'\s*=>\s*)([^\r\n]+),\s*\r?\n/","\$1(\$2) . '-f19-anonymous-v1',\n",$s,1,$count);
        if ($count!==1) throw new RuntimeException('Versione consenso non trovata.');
        return $new;
    });
    foreach ($edits as $path=>[$old,$new]) {
        if (!is_writable($path)) throw new RuntimeException('Non scrivibile: '.$path);
        echo "Aggiornamento: ".substr($path,strlen($root)+1)."\n";
    }
    if (in_array('--check',$argv,true)) { echo "Verifica OK (nessuna modifica).\n"; exit; }
    $written=[];
    try {
        foreach ($edits as $path=>[$old,$new]) {
            $written[$path]=$old;
            if (file_put_contents($path,$new)===false) throw new RuntimeException("Scrittura fallita $path");
        }
    } catch (Throwable $e) { foreach ($written as $path=>$old) file_put_contents($path,$old); throw $e; }
    echo "Installazione completata. Configurare il consenso e l'archivio prima dell'attivazione.\n";
} catch(Throwable $e) { fwrite(STDERR,$e->getMessage()."\n"); exit(1); }
