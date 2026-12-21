<?php
// Integratore non distruttivo: eseguire dalla root del progetto CLIENT.
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
$root=__DIR__; $changes=[];
function readSource(string $path): string {
    if (!is_file($path) || !is_readable($path)) throw new RuntimeException("File mancante: $path");
    $s=file_get_contents($path);
    if ($s===false) throw new RuntimeException("Lettura fallita: $path");
    return $s;
}
try {
    foreach (['artisan','routes/f19-home-offers-schedule.php','app/Services/F19HomeOffers.php','app/Console/Commands/RefreshHomeOffers.php'] as $required) readSource("$root/$required");
    $controller="$root/app/Http/Controllers/DashboardController.php";
    $old=readSource($controller);
    $line='$productsDiscounted = app(\\App\\Services\\F19HomeOffers::class)->products();';
    if (!str_contains($old,$line)) {
        $pattern='/\$productsDiscounted\s*=\s*(?:\\\\App\\\\Models\\\\)?Product::where\(\s*[\'"]discounted[\'"]\s*,\s*1\s*\)\s*->get\(\s*\)\s*;/';
        if (preg_match_all($pattern,$old)!==1) throw new RuntimeException('DashboardController: selezione originale non riconosciuta. Invia il controller aggiornato. Nessuna modifica applicata.');
        $changes[$controller]=preg_replace_callback($pattern,fn()=>$line,$old,1);
    }
    $console="$root/routes/console.php";$old=readSource($console);
    $line="require __DIR__.'/f19-home-offers-schedule.php';";
    if (!str_contains($old,$line)) {
        if (!str_starts_with(ltrim($old),'<?php') || str_ends_with(rtrim($old),'?>')) throw new RuntimeException('Formato console.php non previsto.');
        $changes[$console]=rtrim($old)."\n\n// Rotazione offerte homepage Farmacia19\n".$line."\n";
    }
    // Hide the slider when no eligible product exists, without modifying its cards.
    $view="$root/resources/views/index.blade.php";$old=readSource($view);
    $start='<!-- trending item -->'; $end='<!-- trending item end -->';
    $note=''; $marker='{{-- F19 HOME OFFERS visibility --}}';
    if (!str_contains($old,$marker)) {
        $a=strpos($old,$start);$b=strpos($old,$end);
        if ($a!==false && $b!==false && $b>$a && substr_count($old,$start)===1 && substr_count($old,$end)===1 && str_contains(substr($old,$a,$b-$a),'$productsDiscounted')) {
            $changes[$view]=str_replace([$start,$end],[$marker."\n        @if(\$productsDiscounted->isNotEmpty())\n        ".$start,$end."\n        @endif"],$old);
        } else $note="Nota: sezione grafica diversa dal sorgente noto; non modificata.\n";
    }
    foreach($changes as $path=>$data) if (str_ends_with($path,'.php') && !str_ends_with($path,'.blade.php')) token_get_all($data,TOKEN_PARSE);
    if(in_array('--check',$argv,true)){echo "Verifica OK.\n".$note;exit;}
    if(!$changes){echo "Collegamenti già installati.\n".$note;exit;}
    $backup=$root.'/storage/app/f19-home-offers-install-'.date('Ymd-His').'-'.bin2hex(random_bytes(3));
    if(!mkdir($backup,0750,true)) throw new RuntimeException('Backup fallito.');
    $staged=[];$done=[];
    try {
        foreach($changes as $path=>$data){
            if(!copy($path,$backup.'/'.basename($path)))throw new RuntimeException('Backup fallito: '.$path);
            $tmp=tempnam(dirname($path),'.f19-offers-');
            if($tmp===false)throw new RuntimeException('File temporaneo non disponibile.');
            $staged[$path]=$tmp;
            if(file_put_contents($tmp,$data)!==strlen($data))throw new RuntimeException('Scrittura incompleta.');
            chmod($tmp,fileperms($path)&0777);
        }
        foreach($staged as $path=>$tmp){if(!rename($tmp,$path))throw new RuntimeException('Installazione incompleta.');$done[]=$path;}
    }catch(Throwable $e){foreach($done as $path)copy($backup.'/'.basename($path),$path);throw $e;}
    finally{foreach($staged as $tmp)if(is_file($tmp))unlink($tmp);}
    echo "Installazione CLIENT OK. Backup: $backup\n".$note;
}catch(Throwable $e){fwrite(STDERR,$e->getMessage()."\n");exit(1);}
