<?php
// Farmacia19 – installatore delle integrazioni, esclusivamente da shell CLI.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

const F19_PROJECT = 'client';

function f19Read(string $file): string {
    $source = file_get_contents($file);
    if ($source === false) throw new RuntimeException("Impossibile leggere: ".$file);
    return $source;
}

function f19Eol(string $source): string {
    return str_contains($source, "\r\n") ? "\r\n" : "\n";
}

function f19Route(string $source): string {
    $tokens = token_get_all($source, TOKEN_PARSE);
    // A reference in an actual PHP string (not a comment) may be a previous installation.
    $existing = 0;
    foreach ($tokens as $token) {
        if (is_array($token) && $token[0] === T_CONSTANT_ENCAPSED_STRING &&
            str_contains($token[1], 'f19-assistant.php')) {
            $existing++;
        }
    }
    $requirePattern = '~\b(?:require|include)(?:_once)?\s*\(?\s*__DIR__\s*\.\s*[\'"]/f19-assistant\.php[\'"]\s*\)?\s*;~';
    if ($existing === 1 && preg_match($requirePattern, $source)) return $source;
    if ($existing !== 0 || str_contains($source, 'assistente-f19') || str_contains($source, 'f19.assistant.admin.')) {
        throw new RuntimeException('Integrazione rotte gia presente o non riconosciuta. Nessun file modificato; verifica routes/web.php.');
    }
    // Append inside PHP; a final closing PHP tag is preserved if present.
    $offset = 0;
    $inPhp = false;
    $lastClose = null;
    foreach ($tokens as $token) {
        $text = is_array($token) ? $token[1] : $token;
        if (is_array($token)) {
            if ($token[0] === T_OPEN_TAG) $inPhp = true;
            if ($token[0] === T_CLOSE_TAG) { $inPhp = false; $lastClose = $offset; }
        }
        $offset += strlen($text);
    }
    if ($inPhp) {
        $pos = strlen($source);
    } elseif ($lastClose !== null && preg_match('~^\?>\s*$~', substr($source, $lastClose))) {
        $pos = $lastClose;
    } else {
        throw new RuntimeException('Fine del file routes/web.php non riconosciuta.');
    }
    $nl = f19Eol($source);
    $line = $nl.$nl."// Farmacia19: Assistente AI V3.".$nl."require __DIR__.'/f19-assistant.php';".$nl;
    $next = substr($source, 0, $pos).$line.substr($source, $pos);
    token_get_all($next, TOKEN_PARSE);
    return $next;
}

function f19Layout(string $source, string $role): string {
    $view = $role === 'admin' ? 'f19-assistant.menu' : 'f19-assistant.widget';
    $include = "@include('".$view."')";
    $pattern = '~@include\s*\(\s*[\'"]'.preg_quote($view,'~').'[\'"]\s*\)~';
    $visible = preg_replace('~\{\{--.*?--\}\}~s', '', $source);
    $count = preg_match_all($pattern, $visible ?? $source);
    if ($count === 1) return $source;
    if ($count > 1 || str_contains($source, $view)) {
        throw new RuntimeException("Riferimento duplicato o non riconosciuto: ".$view);
    }
    $nl = f19Eol($source);
    if ($role === 'client') {
        if (preg_match_all('~</body\s*>~i', $source, $matches, PREG_OFFSET_CAPTURE) !== 1) {
            throw new RuntimeException('Tag </body> del layout non univoco. Nessun file modificato.');
        }
        $pos = $matches[0][0][1];
        // Insert before the closing body line, preserving every existing byte.
        $lineStart = strrpos(substr($source,0,$pos), "\n");
        $lineStart = $lineStart === false ? 0 : $lineStart+1;
        $indent = substr($source,$lineStart,$pos-$lineStart);
        if (trim($indent) === '') {
            return substr($source,0,$lineStart).$indent.'    '.$include.$nl.substr($source,$lineStart);
        }
        return substr($source,0,$pos).$nl.'    '.$include.$nl.substr($source,$pos);
    }
    // Insert at the top level of the existing admin navigation. Prefer after Panoramica.
    if (preg_match_all('~<ul\b[^>]*\bclass\s*=\s*(["\'])[^"\']*\bnav-list\b[^"\']*\1[^>]*>~i', $source, $matches, PREG_OFFSET_CAPTURE) !== 1) {
        throw new RuntimeException('Menu admin nav-list non univoco. Nessun file modificato.');
    }
    $pos = $matches[0][0][1]+strlen($matches[0][0][0]);
    $rest = substr($source,$pos);
    if (preg_match('~^\s*<li\b[^>]*>\s*<a\b[^>]*\bhref\s*=\s*["\']/dashboard["\'][^>]*>.*?</a>\s*</li>~is', $rest, $first)) {
        $pos += strlen($first[0]);
    }
    return substr($source,0,$pos).$nl.'        '.$include.substr($source,$pos);
}

function f19Write(string $path, string $bytes, int $mode): void {
    $temp = tempnam(dirname($path), '.f19-ai-');
    if ($temp === false) throw new RuntimeException('Creazione file temporaneo fallita.');
    try {
        if (file_put_contents($temp,$bytes,LOCK_EX) !== strlen($bytes)) throw new RuntimeException("Scrittura incompleta: ".$path);
        if (!chmod($temp,$mode)) throw new RuntimeException("Permessi non applicati: ".$path);
        if (!rename($temp,$path)) throw new RuntimeException("Sostituzione fallita: ".$path);
    } finally { if (is_file($temp)) unlink($temp); }
}

try {
    $root = __DIR__;
    $role = F19_PROJECT;
    $layout = $role === 'admin' ? 'resources/views/navbar.blade.php' : 'resources/views/master.blade.php';
    $view = $role === 'admin' ? 'menu' : 'widget';
    $controller = $role === 'admin' ? 'F19AssistantAdminController.php' : 'F19AssistantController.php';
    foreach (['artisan','routes/web.php',$layout,'routes/f19-assistant.php',
              'app/Http/Controllers/'.$controller,'config/f19-assistant.php',
              'resources/views/f19-assistant/'.$view.'.blade.php'] as $required) {
        if (!is_file($root.'/'.$required)) throw new RuntimeException('File mancante: '.$required.'. Estrai il pacchetto nella root Laravel corretta.');
    }
    $pathRoutes = $root.'/routes/web.php';
    $pathLayout = $root.'/'.$layout;
    token_get_all(f19Read($root.'/routes/f19-assistant.php'), TOKEN_PARSE);
    $original = [$pathRoutes=>f19Read($pathRoutes), $pathLayout=>f19Read($pathLayout)];
    $next = [$pathRoutes=>f19Route($original[$pathRoutes]), $pathLayout=>f19Layout($original[$pathLayout],$role)];
    $changes = [];
    foreach ($next as $path=>$bytes) {
        echo str_replace($root.'/','',$path).': '.($bytes === $original[$path] ? 'gia integrato' : 'da integrare').PHP_EOL;
        if ($bytes !== $original[$path]) $changes[$path] = $bytes;
    }
    if (!$changes || in_array('--check',$argv,true)) { echo "Verifica completata; nessun file modificato.".PHP_EOL; exit(0); }
    // Check both targets before any write, preserve existing bytes in a private backup.
    $backup = $root.'/storage/app/f19-assistant-install-backups/'.date('Ymd-His').'-'.bin2hex(random_bytes(4));
    if (!mkdir($backup,0700,true)) throw new RuntimeException('Impossibile creare il backup.');
    $modes = [];
    foreach ($changes as $path=>$bytes) {
        if (f19Read($path) !== $original[$path]) throw new RuntimeException('Il file e cambiato durante la preparazione: '.$path);
        $modes[$path] = fileperms($path) & 0777;
        $destination = $backup.'/'.basename($path);
        if (file_put_contents($destination,$original[$path],LOCK_EX) !== strlen($original[$path])) {
            throw new RuntimeException('Copia di sicurezza incompleta. Nessun file del progetto modificato.');
        }
        chmod($destination,0600);
    }
    $written = [];
    try {
        foreach ($changes as $path=>$bytes) {
            if (f19Read($path) !== $original[$path]) throw new RuntimeException('File modificato contemporaneamente: '.$path);
            f19Write($path,$bytes,$modes[$path]);
            $written[] = $path;
            if (f19Read($path) !== $bytes) throw new RuntimeException('Verifica scrittura fallita: '.$path);
        }
    } catch (Throwable $e) {
        foreach (array_reverse($written) as $path) {
            // Do not overwrite any further concurrent edits.
            try {
                if (f19Read($path) === $next[$path]) f19Write($path,$original[$path],$modes[$path]);
            } catch (Throwable $ignored) { }
        }
        throw new RuntimeException($e->getMessage().' Backup disponibile: '.$backup);
    }
    echo "Integrazione completata in ".$role.". Backup: ".$backup.PHP_EOL;
    echo "I file originali sono stati aggiornati sul posto. Nessun altro file e stato sostituito.".PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR,"ERRORE: ".$e->getMessage().PHP_EOL);
    exit(1);
}
