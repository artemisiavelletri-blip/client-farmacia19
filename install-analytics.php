<?php
// Run from the Laravel client's root. Only small targeted edits; never replaces search logic.
$root=__DIR__;
$edits=[];
function edit($file,$fn) {
    global $root,$edits;
    $path=$root.'/'.$file;
    if (!is_file($path)) throw new RuntimeException("File mancante: $file");
    $original=$edits[$path][0]??file_get_contents($path); $old=$edits[$path][1]??$original; $new=$fn($old);
    if ($original!==$new) $edits[$path]=[$original,$new];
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
        return once($s,"\$product->increment('views_count');",'// F19_ANALYTICS: conteggio anonimo asincrono, nessuna scrittura in questa richiesta.','// F19_ANALYTICS:');
    });
    edit('routes/api.php',fn($s)=>appendRequire($s,'f19-analytics-api.php'));
    edit('routes/console.php',fn($s)=>appendRequire($s,'f19-analytics-console.php'));
    edit('routes/web.php',fn($s)=>appendRequire($s,'f19-personal-web.php'));
    edit('routes/api.php',fn($s)=>appendRequire($s,'f19-personal-api.php'));
    edit('resources/views/partials/f19-cookie-head.blade.php',function($s){
        // Use nowdoc to avoid PHP interpolation of quoted Blade expressions.
        $line=<<<'BLADE'
@if(config('f19-analytics.enabled'))<script id="f19-statistics-config" data-personal="{{ config('f19-analytics.personal_enabled') && auth()->check() && auth()->user()->role==='user' ? 1 : 0 }}" data-csrf="{{ auth()->check()?csrf_token():'' }}" defer src="{{ asset('js/f19-anonymous-statistics.js') }}?v=2"></script>@endif
BLADE;
        if (str_contains($s,'id="f19-statistics-config"')) return $s;
        if (str_contains($s,'f19-anonymous-statistics.js')) {
            $new=preg_replace('/^.*f19-anonymous-statistics\.js.*$/m',$line,$s,1,$count);
            if ($count!==1) throw new RuntimeException('Script statistiche non trovato.');
            return $new;
        }
        return rtrim($s)."\n".$line."\n";
    });
    edit('resources/views/products/shop-single.blade.php',fn($s)=>once($s,"@section('content')","@section('content')\n    @include('partials.f19-stat-event', ['event'=>'view', 'id'=>\$product->id])",'partials.f19-stat-event'));
    edit('resources/views/products/shop-search.blade.php',fn($s)=>once($s,"@section('content')","@section('content')\n    @if(config('f19-analytics.enabled') && is_string(request('search')) && trim(request('search')) !== '' && (int)request('page',1) === 1 && !request()->ajax() && method_exists(\$products,'total'))\n        @include('partials.f19-stat-event', ['event'=>'search','term'=>\\App\\Services\\F19AnonymousStatistics::term(request('search')),'zero'=>\$products->total()===0])\n    @endif",'partials.f19-stat-event'));
    edit('resources/views/partials/f19-cookie-banner.blade.php',function($s){
        if (str_contains($s,'Statistiche anonime interne')) return $s;
        $block=<<<'BLADE'
        <div class="f19-cookie-option"><div><strong>Statistiche anonime interne</strong><small>Contatori aggregati del catalogo, senza account, testo libero delle ricerche o identificativi di navigazione. Le preferenze personali sono separate nelle impostazioni account.</small></div><span class="f19-cookie-badge">{{ config('f19-analytics.enabled')?'Attive':'Non attive' }}</span></div>
BLADE;
        $s=once($s,'<label class="f19-cookie-option" for="f19-cookie-analytics">',$block."\n        ".'<label class="f19-cookie-option" for="f19-cookie-analytics">','Statistiche anonime interne');
        $s=str_replace('<strong>Statistiche</strong>','<strong>Statistiche facoltative di terze parti</strong>',$s);
        $s=preg_replace('/<p id="f19-cookie-description">.*?<\/p>/s','<p id="f19-cookie-description">Utilizziamo cookie necessari e misurazioni anonime interne aggregate. Gli eventuali strumenti facoltativi richiedono il tuo consenso. Le preferenze individuali si gestiscono separatamente nell’account.</p>',$s);
        return $s;
    });
    edit('resources/views/partials/f19-cookie-policy.blade.php',function($s){
        if (str_contains($s,'F19-STAT-V2')) return $s;
        $old='Le visualizzazioni dei prodotti sono conteggiate in forma aggregata, senza creare un nuovo storico di consultazione per utente o sessione.';
        $previous='Se autorizzi le statistiche facoltative, Farmacia19 raccoglie contatori di consultazioni, ricerche e aggiunte al carrello, per giorno e canale. Il sistema non conserva account, identificativi di dispositivo, sessioni o testo libero delle ricerche nelle statistiche. Le misurazioni sono salvate in blocco sul server. Puoi revocare la scelta in qualsiasi momento.';
        $replacement='<!-- F19-STAT-V2 -->Farmacia19 elabora internamente contatori anonimi per giorno, canale e prodotto, anche senza accesso o consenso facoltativo. Non associa identificativi, account o testo libero delle ricerche a questi contatori. Le statistiche individuali, separate e facoltative, riguardano esclusivamente termini e prodotti non sensibili selezionati; si autorizzano nelle impostazioni dell’account e sono conservate per un massimo di 90 giorni. La revoca elimina lo storico individuale senza alterare i totali anonimi. I log tecnici di sicurezza sono separati.';
        if (str_contains($s,$previous)) return str_replace($previous,$replacement,$s);
        return once($s,$old,$replacement,'F19-STAT-V2');
    });
    edit('config/f19-cookies.php',function($s){
        if (str_contains($s,'2026-12-20.2-')) return $s;
        $new=preg_replace("/^\s*'version'\s*=>[^\r\n]+,\s*$/m","    'version' => '2026-12-20.2-' . (env('F19_COOKIE_ANALYTICS_ENABLED', false) ? 'stats' : 'technical'),",$s,1,$count);
        if ($count!==1) throw new RuntimeException('Versione consenso non trovata.');
        return $new;
    });
    edit('resources/views/auth/settingsSideBar.blade.php',function($s){
        if (str_contains($s,'statistics-privacy')) return $s;
        if (str_contains($s,"['logout','Esci','sign-out-alt']")) {
            $s=str_replace("['logout','Esci','sign-out-alt']", "['statistics-privacy','Privacy e statistiche','shield-alt'],\n        ['logout','Esci','sign-out-alt']",$s);
            return str_replace("default => 0","request()->is('settings/statistics-privacy') => 4,\n        default => 0",$s);
        }
        throw new RuntimeException('Menu account non riconosciuto; inviare settingsSideBar.blade.php.');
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
