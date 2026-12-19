<?php
// Eseguire una sola volta dalla root Laravel del sito pubblico: php install-related.php
// Non sovrascrive i file integrali del progetto; aggiunge due piccoli collegamenti.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = __DIR__;
$model = $root.'/app/Models/Product.php';
$console = $root.'/routes/console.php';
foreach ([$model, $console, $root.'/artisan', $root.'/routes/f19-related.php',
    $root.'/app/Services/RelatedProducts.php'] as $file) {
    if (!is_file($file)) { fwrite(STDERR, "File mancante: $file\n"); exit(1); }
}
$original = file_get_contents($model);
$routes = file_get_contents($console);
if ($original === false || $routes === false) { fwrite(STDERR, "Lettura file fallita.\n"); exit(1); }
$marker = '// F19 RELATED: usa l’indice dedicato solo se abilitato.';
$hook = "\n        ".$marker."\n        if (config('f19-related.enabled', false)) {\n            return app(\\App\\Services\\RelatedProducts::class)->forProduct(\$this, (int) \$limit);\n        }\n";
$modified = $original;
if (!str_contains($original, $marker)) {
    $pattern = '/^[ \t]*public function relatedProducts\(\s*\$limit\s*=\s*4\s*\)\s*\{/m';
    if (preg_match_all($pattern, $original) !== 1) {
        fwrite(STDERR, "Metodo relatedProducts diverso dal sorgente noto. Nessun file modificato: integra a mano come da LEGGIMI.\n"); exit(1);
    }
    $modified = preg_replace_callback($pattern, fn ($m) => $m[0].$hook, $original, 1);
}
$line = "require __DIR__.'/f19-related.php';";
$modifiedRoutes = $routes;
if (!str_contains($routes, $line)) {
    if (!str_starts_with(ltrim($routes), '<?php') || str_ends_with(rtrim($routes), '?>')) {
        fwrite(STDERR, "Formato console.php non previsto. Nessun file modificato.\n"); exit(1);
    }
    $modifiedRoutes = rtrim($routes)."\n\n// F19 RELATED: schedulazioni indipendenti.\n".$line."\n";
}
$changes = [];
if ($modified !== $original) $changes[$model] = $modified;
if ($modifiedRoutes !== $routes) $changes[$console] = $modifiedRoutes;
if (!$changes) { echo "Collegamenti già installati.\n"; exit(0); }
$backup = $root.'/storage/app/f19-related-install-'.date('Ymd-His').'-'.bin2hex(random_bytes(3));
if (!mkdir($backup, 0750, true)) { fwrite(STDERR, "Backup non riuscito.\n"); exit(1); }
$staged = [];
try {
    foreach ($changes as $path => $data) {
        if (!copy($path, $backup.'/'.basename($path))) throw new RuntimeException('Backup fallito.');
        $tmp = tempnam(dirname($path), '.f19-related-');
        if ($tmp === false) throw new RuntimeException('File temporaneo non disponibile.');
        $staged[$path] = $tmp;
        if (file_put_contents($tmp, $data) !== strlen($data)) throw new RuntimeException('Scrittura incompleta.');
        chmod($tmp, fileperms($path) & 0777);
        // Il PHP che esegue l'installer verifica la sintassi dei due file.
        token_get_all($data, TOKEN_PARSE);
    }
    $done = [];
    foreach ($staged as $path => $tmp) {
        if (!rename($tmp, $path)) {
            foreach ($done as $previous) copy($backup.'/'.basename($previous), $previous);
            throw new RuntimeException('Installazione incompleta, verificare backup.');
        }
        $done[] = $path;
    }
    echo "OK: patch integrata. Backup: $backup\n";
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage()."\n");
    exit(1);
} finally {
    foreach ($staged as $tmp) if (is_file($tmp)) unlink($tmp);
}
