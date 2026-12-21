<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
try {
    $dry = in_array('--dry-run', $argv, true);
    $root = realpath(getcwd());
    if (!$root || !is_file($root.'/artisan')) throw new RuntimeException('Eseguire dalla root del progetto client Laravel.');
    $path = $root.'/app/Http/Controllers/ProductController.php';
    $source = file_get_contents($path);
    if ($source === false) throw new RuntimeException('Controller non trovato.');
    $marker = '// F19 offerte e novità: pagina dedicata.';
    if (str_contains($source, $marker)) { echo "Controller già aggiornato.\n"; exit; }
    $pattern = '/(public function shop_search\(\$type\s*=\s*null\)\s*\{)/';
    if (preg_match_all($pattern, $source) !== 1) throw new RuntimeException('Firma shop_search non riconosciuta. Nessun file modificato.');
    $eol = str_contains($source,"\r\n") ? "\r\n" : "\n";
    $insertion = $eol . '        ' . $marker . $eol . "        if (in_array(\$type, ['offerts', 'new'], true)) {" . $eol . '            return app(\\App\\Services\\PublicOfferCatalog::class)->render(request(), $type);' . $eol . '        }' . $eol;
    $updated = preg_replace_callback($pattern, static fn($match) => $match[1].$insertion, $source, 1);
    if (!is_string($updated)) throw new RuntimeException('Sostituzione non riuscita.');
    foreach (['app/Services/PublicOfferCatalog.php','resources/views/products/shop-offers-news.blade.php','resources/views/products/shop-grid.blade.php','resources/views/products/f19-pagination.blade.php','public/css/f19-page-nav.css','public/css/f19-offers-news.css'] as $file) {
        if (!is_file($root.'/'.$file)) throw new RuntimeException('Estrarre prima lo ZIP nella root: manca '.$file);
    }
    if (!function_exists('exec')) throw new RuntimeException('exec non disponibile per il controllo PHP.');
    $tmp = tempnam(dirname($path), '.f19-offers-');
    if ($tmp === false) throw new RuntimeException('Impossibile creare file temporaneo.');
    try {
        if (file_put_contents($tmp, $updated) !== strlen($updated)) throw new RuntimeException('Scrittura incompleta.');
        $output = []; $status = 1;
        exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($tmp).' 2>&1', $output, $status);
        if ($status !== 0) throw new RuntimeException(implode("\n", $output));
        $output = []; $status = 1;
        exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($root.'/app/Services/PublicOfferCatalog.php').' 2>&1', $output, $status);
        if ($status !== 0) throw new RuntimeException(implode("\n", $output));
        if ($dry) { echo "Verifica superata. Controller non modificato.\n"; return; }
        $backup = $root.'/storage/app/f19-offers-backup-'.date('Ymd-His').'-'.bin2hex(random_bytes(3));
        if (!mkdir($backup, 0750, true) || !copy($path, $backup.'/ProductController.php')) throw new RuntimeException('Backup non riuscito.');
        if (file_get_contents($path) !== $source) throw new RuntimeException('Controller cambiato durante la preparazione.');
        if (!chmod($tmp, fileperms($path) & 0777) || !rename($tmp, $path)) throw new RuntimeException('Sostituzione controller non riuscita.');
        echo "Controller aggiornato. Backup: $backup\n";
    } finally { if (is_file($tmp)) unlink($tmp); }
} catch (Throwable $e) { fwrite(STDERR, 'ERRORE: '.$e->getMessage()."\n"); exit(1); }
