<?php
// Only ensures the previous analytics include is present; never replaces search logic.
$path=__DIR__.'/resources/views/products/shop-search.blade.php';
if(!is_file($path)){fwrite(STDERR,"Vista ricerca non trovata.\n");exit(1);}
$s=file_get_contents($path);
if(str_contains($s,'partials.f19-stat-event')){
    echo "Evento ricerca gia presente.\n";exit;
}
$needle="@section('content')";
if(substr_count($s,$needle)!==1){fwrite(STDERR,"Vista ricerca non riconosciuta. Inviare shop-search.blade.php.\n");exit(1);}
$block=<<<'BLADE'

    @if(config('f19-analytics.enabled') && is_string(request('search')) && trim(request('search')) !== '' && (int)request('page',1) === 1 && !request()->ajax() && method_exists($products,'total'))
        @include('partials.f19-stat-event', ['event'=>'search','term'=>\App\Services\F19AnonymousStatistics::term(request('search')),'zero'=>$products->total()===0])
    @endif
BLADE;
if(in_array('--check',$argv,true)){echo "Verifica OK.\n";exit;}
if(file_put_contents($path,str_replace($needle,$needle.$block,$s))===false){fwrite(STDERR,"Scrittura fallita.\n");exit(1);}
echo "Evento ricerca installato.\n";
