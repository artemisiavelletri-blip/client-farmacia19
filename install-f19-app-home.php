<?php
// Apply only the two targeted home API updates, preserving any other edits.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
try {
    $file=__DIR__.'/app/Http/Controllers/Api/HomeController.php';
    $source=file_get_contents($file);
    if ($source===false) throw new RuntimeException('HomeController mancante.');
    $next=$source;
    if (!str_contains($next,'F19 APP HOME OFFERS')) {
        $pattern='/\$products\s*=\s*Product::query\(\)\s*->where\(\s*[\'"]discounted[\'"]\s*,\s*1\s*\)\s*->orderBy\(\s*[\'"]id[\'"]\s*,\s*[\'"]desc[\'"]\s*\)\s*->limit\(20\)\s*->get\(\)\s*->map\(function\s*\(\$product\)\s*\{.*?\}\s*\);/s';
        if (preg_match_all($pattern,$next)!==1) throw new RuntimeException('Selezione offerte API diversa: inviare HomeController.php aggiornato. Nessuna modifica applicata.');
        if (!is_file(__DIR__.'/app/Services/F19HomeOffers.php')) throw new RuntimeException('Installare prima il servizio offerte automatiche.');
        $next=preg_replace_callback($pattern,static fn()=> '// F19 APP HOME OFFERS'."\n        ".'$products = app(\\App\\Services\\F19HomeOffers::class)->products()'
            ."\n            ".'->map(fn ($product) => CategoryProductsController::productJson($product))->values();',$next,1);
    }
    if (!str_contains($next,"'mobile_image_url'")) {
        $pattern='/^([ \t]*)[\'"]link[\'"]\s*=>\s*\$image->link,\s*$/m';
        if (preg_match_all($pattern,$next)!==1) throw new RuntimeException('Slider API diverso: inviare HomeController.php aggiornato. Nessuna modifica applicata.');
        $next=preg_replace_callback($pattern,static fn($m)=>$m[1]."'mobile_image_url' => !empty(\$image->mobile_path) ? asset('storage-admin/' . \$image->mobile_path) : null,\n".$m[1]."'link' => \$image->link,\n",$next,1);
    }
    if (str_contains($next,'DB::') && !str_contains($next,'use Illuminate\\Support\\Facades\\DB;')) {
        $next=preg_replace_callback('/^namespace App\\\\Http\\\\Controllers\\\\Api;\s*$/m', static fn($m)=>rtrim($m[0])."\n\nuse Illuminate\\Support\\Facades\\DB;\n",$next,1);
    }
    token_get_all($next,TOKEN_PARSE);
    if ($next===$source || in_array('--check',$argv,true)) { echo "Verifica OK.\n"; exit; }
    $backup=__DIR__.'/storage/app/f19-app-home-'.date('Ymd-His').'-'.bin2hex(random_bytes(3)).'.php';
    if (!copy($file,$backup)) throw new RuntimeException('Backup fallito.');
    $temp=tempnam(dirname($file),'.f19-app-');
    try {
        if ($temp===false || file_put_contents($temp,$next)!==strlen($next)) throw new RuntimeException('Scrittura fallita.');
        chmod($temp,fileperms($file)&0777);
        if (!rename($temp,$file)) throw new RuntimeException('Sostituzione fallita.');
    } finally { if ($temp && is_file($temp)) unlink($temp); }
    echo "Home API aggiornata. Backup: $backup\n";
} catch (Throwable $e) { fwrite(STDERR,$e->getMessage()."\n"); exit(1); }
