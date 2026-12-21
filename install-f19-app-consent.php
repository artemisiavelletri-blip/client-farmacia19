<?php
// Register the app consent endpoints without replacing the application's API routes.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
try {
    $root = __DIR__;
    $file = $root.'/routes/api.php';
    foreach (['routes/api.php','routes/f19-personal-api.php',
        'app/Services/F19PersonalStatistics.php','app/Services/F19CatalogSearchTerm.php',
        'config/f19-analytics.php'] as $required) {
        if (!is_file($root.'/'.$required)) {
            throw new RuntimeException("File mancante: $required. Nessuna modifica alle rotte.");
        }
    }
    $config = file_get_contents($root.'/config/f19-analytics.php');
    if (!str_contains($config, '2026-12-21.1')) {
        throw new RuntimeException('Versione consenso non allineata: verificare config/f19-analytics.php. Nessuna modifica alle rotte.');
    }
    $source = file_get_contents($file);
    if ($source === false) throw new RuntimeException('Impossibile leggere routes/api.php.');
    $tokens = token_get_all($source, TOKEN_PARSE);
    // Ignore comments, but do not register twice if there is already any file reference.
    foreach ($tokens as $token) {
        if (is_array($token) && $token[0] === T_CONSTANT_ENCAPSED_STRING
            && str_contains($token[1], 'f19-personal-api.php')) {
            echo "File rotte gia' richiamato. Verificare le rotte con artisan.\n";
            exit;
        }
    }
    if (str_contains($source, 'personal-statistics/app')) {
        throw new RuntimeException('API gia presenti in routes/api.php: verificare le rotte prima di aggiungerne altre.');
    }
    $next = rtrim($source);
    if (str_ends_with($next, '?>')) $next = rtrim(substr($next, 0, -2));
    $next .= "\n\n// Farmacia19: statistiche personali app e account.\nrequire_once __DIR__.'/f19-personal-api.php';\n";
    token_get_all($next, TOKEN_PARSE);
    token_get_all(file_get_contents($root.'/routes/f19-personal-api.php'), TOKEN_PARSE);
    if (in_array('--check', $argv, true)) { echo "Verifica OK: registrazione necessaria.\n"; exit; }
    $backup = $root.'/storage/app/f19-api-routes-'.date('Ymd-His').'-'.bin2hex(random_bytes(3)).'.php';
    if (!copy($file, $backup)) throw new RuntimeException('Backup fallito.');
    $temp = tempnam(dirname($file), '.f19-api-');
    try {
        if ($temp === false || file_put_contents($temp, $next) !== strlen($next))
            throw new RuntimeException('Scrittura fallita.');
        chmod($temp, fileperms($file) & 0777);
        if (!rename($temp, $file)) throw new RuntimeException('Sostituzione fallita.');
    } finally { if ($temp && is_file($temp)) unlink($temp); }
    echo "Rotte del consenso registrate. Backup: $backup\n";
} catch (Throwable $e) { fwrite(STDERR,$e->getMessage()."\n"); exit(1); }
