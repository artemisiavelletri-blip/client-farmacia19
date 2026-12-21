<?php
declare(strict_types=1);

// Farmacia19 – installazione mirata catalogo, solo da terminale.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

const F19_EXPECTED_VIEW_SHA = '01ffb905a47b800b0726a4874eb516f8aade97b6a06269f597e59d20f4e94a96';

function f19Read(string $path): string
{
    $text = @file_get_contents($path);
    if ($text === false) {
        throw new RuntimeException("Impossibile leggere: {$path}");
    }
    return $text;
}

function f19Normalise(string $text): string
{
    return str_replace(["\r\n", "\r"], "\n", $text);
}

function f19Stage(string $path, string $text): string
{
    $temp = tempnam(dirname($path), '.f19-catalogo-');
    if ($temp === false) {
        throw new RuntimeException("Impossibile creare file temporaneo: {$path}");
    }
    try {
        $size = file_put_contents($temp, $text);
        if ($size === false || $size !== strlen($text)) {
            throw new RuntimeException("Scrittura incompleta: {$path}");
        }
        $mode = fileperms($path);
        if ($mode === false || !chmod($temp, $mode & 0777)) {
            throw new RuntimeException("Impossibile conservare i permessi: {$path}");
        }
        return $temp;
    } catch (Throwable $e) {
        @unlink($temp);
        throw $e;
    }
}

function f19Main(array $argv): void
{
    $rootArg = '.';
    $dryRun = false;
    for ($i = 1; $i < count($argv); $i++) {
        $arg = $argv[$i];
        if ($arg === '--dry-run') {
            $dryRun = true;
        } elseif ($arg === '--root') {
            if (!isset($argv[$i + 1])) {
                throw new RuntimeException('Specificare un percorso dopo --root.');
            }
            $rootArg = $argv[++$i];
        } elseif (str_starts_with($arg, '--root=')) {
            $rootArg = substr($arg, 7);
        } elseif ($arg === '--help' || $arg === '-h') {
            echo "Uso: php install-f19-catalogo.php [--root /percorso/client] [--dry-run]\n";
            return;
        } else {
            throw new RuntimeException("Opzione sconosciuta: {$arg}");
        }
    }

    $root = realpath($rootArg);
    if ($root === false) {
        throw new RuntimeException('Cartella client non trovata.');
    }
    $controller = $root . '/app/Http/Controllers/ProductController.php';
    $view = $root . '/resources/views/products/shop-grid.blade.php';
    if (!is_file($root . '/artisan') || !is_file($controller) || !is_file($view)) {
        throw new RuntimeException('Cartella client non riconosciuta. Specifica --root /percorso/progetto.');
    }

    $payload = __DIR__ . '/payload';
    $oldMethod = f19Normalise(f19Read($payload . '/shop-grid-method-original.txt'));
    $newMethod = f19Normalise(f19Read($payload . '/shop-grid-method-new.txt'));
    $newView = f19Read($payload . '/resources/views/products/shop-grid.blade.php');
    $controllerBefore = f19Read($controller);
    $viewBefore = f19Read($view);
    $controllerNormalised = f19Normalise($controllerBefore);
    $changes = [];

    if (substr_count($controllerNormalised, $newMethod) === 1 && substr_count($controllerNormalised, $oldMethod) === 0) {
        echo "Controller: aggiornamento già presente.\n";
    } elseif (substr_count($controllerNormalised, $oldMethod) === 1 && substr_count($controllerNormalised, $newMethod) === 0) {
        // Sostituzione byte per byte del solo metodo, anche su file con CRLF.
        $oldExact = $oldMethod;
        $newExact = $newMethod;
        if (substr_count($controllerBefore, $oldExact) !== 1) {
            $oldExact = str_replace("\n", "\r\n", $oldMethod);
            $newExact = str_replace("\n", "\r\n", $newMethod);
        }
        if (substr_count($controllerBefore, $oldExact) !== 1) {
            throw new RuntimeException('Terminatori di riga non uniformi nel metodo. Nessuna modifica applicata.');
        }
        $position = strpos($controllerBefore, $oldExact);
        $controllerAfter = substr_replace($controllerBefore, $newExact, $position, strlen($oldExact));
        $changes[$controller] = $controllerAfter;
        echo "Controller: metodo shop_grid_category compatibile.\n";
    } else {
        throw new RuntimeException('Il metodo shop_grid_category è diverso dalla versione verificata. Nessuna modifica applicata. Invia ProductController.php aggiornato.');
    }

    if (f19Normalise($viewBefore) === f19Normalise($newView)) {
        echo "View: aggiornamento già presente.\n";
    } elseif (hash('sha256', f19Normalise($viewBefore)) === F19_EXPECTED_VIEW_SHA) {
        $changes[$view] = $newView;
        echo "View: compatibile.\n";
    } else {
        throw new RuntimeException('shop-grid.blade.php è diversa dalla versione verificata. Nessuna modifica applicata. Invia la view aggiornata.');
    }

    if (!$changes) {
        echo "Tutto già aggiornato.\n";
        return;
    }
    if ($dryRun) {
        echo "Verifica superata. Nessun file modificato.\n";
        return;
    }

    $staged = [];
    $backups = [];
    $applied = [];
    $backupRoot = $root . '/storage/app/f19-catalogo-backup-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4));

    try {
        foreach ($changes as $path => $text) {
            $temp = f19Stage($path, $text);
            $staged[$path] = $temp;
            if ($path === $controller) {
                if (!function_exists('exec')) {
                    throw new RuntimeException('La funzione exec è disabilitata: impossibile validare la sintassi PHP automaticamente.');
                }
                $output = [];
                $exitCode = 1;
                exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($temp) . ' 2>&1', $output, $exitCode);
                if ($exitCode !== 0) {
                    throw new RuntimeException("Controllo sintassi controller fallito:\n" . implode("\n", $output));
                }
                echo implode("\n", $output) . "\n";
            }
        }

        foreach ($staged as $path => $temp) {
            $backup = $backupRoot . substr($path, strlen($root));
            $folder = dirname($backup);
            if (!is_dir($folder) && !mkdir($folder, 0750, true) && !is_dir($folder)) {
                throw new RuntimeException("Impossibile creare la cartella di backup: {$folder}");
            }
            if (!copy($path, $backup)) {
                throw new RuntimeException("Backup non riuscito: {$path}");
            }
            $backups[$path] = $backup;
        }

        if (f19Read($controller) !== $controllerBefore || f19Read($view) !== $viewBefore) {
            throw new RuntimeException('Un file è cambiato durante la preparazione. Nessuna modifica applicata.');
        }

        foreach ($staged as $path => $temp) {
            if (!rename($temp, $path)) {
                throw new RuntimeException("Sostituzione non riuscita: {$path}");
            }
            $applied[] = $path;
        }

        echo "Installazione riuscita. Backup: {$backupRoot}\n";
        echo "Ora esegui: php artisan view:clear\n";
    } catch (Throwable $e) {
        $rollbackErrors = [];
        foreach (array_reverse($applied) as $path) {
            if (!isset($backups[$path]) || !@copy($backups[$path], $path)) {
                $rollbackErrors[] = $path;
            }
        }
        if ($rollbackErrors) {
            throw new RuntimeException($e->getMessage() . "\nRipristinare manualmente i file da {$backupRoot}: " . implode(', ', $rollbackErrors), 0, $e);
        }
        throw $e;
    } finally {
        foreach ($staged as $temp) {
            if (is_file($temp)) {
                @unlink($temp);
            }
        }
    }
}

try {
    f19Main($argv);
} catch (Throwable $e) {
    fwrite(STDERR, "ERRORE: " . $e->getMessage() . "\n");
    exit(1);
}
