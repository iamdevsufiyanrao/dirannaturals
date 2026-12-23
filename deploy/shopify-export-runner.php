<?php
// One-shot Shopify export for hosts without SSH. Upload to public_html, call once, it deletes itself.
// Read-only against the database; writes only to a temp dir that is removed afterwards.
//
//   curl -s -X POST https://dirannaturals.com/shopify-export-runner.php \
//        -d key=SECRET -d delete=1 -o shopify-export.zip
//
// Optional POST fields: base_url (default https://dirannaturals.com), include_inactive=1,
// check=1 (returns JSON diagnostics instead of the archive), delete=1 (remove this file afterwards).
declare(strict_types=1);
set_time_limit(0);
ini_set('memory_limit', '512M');

const SECRET = '__SECRET__';
const APP = '/home3/dirannaturals/diran/laravel-api';

if (strlen(SECRET) < 16 || !hash_equals(SECRET, (string) ($_POST['key'] ?? ''))) {
    http_response_code(404);
    exit;
}

function fail(string $message, int $code = 500): never
{
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode(['ok' => false, 'error' => $message], JSON_UNESCAPED_SLASHES);
    exit;
}

function rmrf(string $path): void
{
    if (is_link($path) || is_file($path)) { unlink($path); return; }
    if (!is_dir($path)) return;
    foreach (scandir($path) as $item) {
        if ($item !== '.' && $item !== '..') rmrf("$path/$item");
    }
    rmdir($path);
}

if (!empty($_POST['check'])) {
    header('Content-Type: application/json');
    echo json_encode([
        'ok' => true,
        'php' => PHP_VERSION,
        'app_exists' => is_file(APP.'/artisan'),
        'command_installed' => is_file(APP.'/app/Console/Commands/ExportShopify.php'),
        'zip' => class_exists('ZipArchive'),
    ]);
    exit;
}

$tmp = sys_get_temp_dir().'/shopify-export-'.bin2hex(random_bytes(6));
$archive = null;

// exit() skips finally blocks, so cleanup lives in a shutdown function.
register_shutdown_function(function () use (&$tmp, &$archive): void {
    rmrf($tmp);
    if ($archive !== null && is_file($archive)) unlink($archive);
    if (!empty($_POST['delete']) && http_response_code() === 200) {
        @unlink(__FILE__);
    }
});

try {
    if (!is_file(APP.'/app/Console/Commands/ExportShopify.php')) {
        fail('ExportShopify.php is not installed in '.APP.'/app/Console/Commands/');
    }
    mkdir($tmp, 0700, true);

    chdir(APP);
    require APP.'/vendor/autoload.php';
    $app = require APP.'/bootstrap/app.php';
    $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
    $kernel->bootstrap();

    $args = [
        '--base-url' => (string) ($_POST['base_url'] ?? 'https://dirannaturals.com'),
        '--out' => $tmp,
    ];
    if (!empty($_POST['include_inactive'])) {
        $args['--include-inactive'] = true;
    }
    $output = new Symfony\Component\Console\Output\BufferedOutput();
    $status = $kernel->call('diran:export-shopify', $args, $output);
    if ($status !== 0) {
        fail('Export failed: '.$output->fetch());
    }
    $summary = $output->fetch();

    // Prefer zip; fall back to tar (PharData is known to work on this host).
    $files = array_values(array_diff(scandir($tmp), ['.', '..']));
    $isZip = class_exists('ZipArchive');
    $archive = $tmp.($isZip ? '.zip' : '.tar');
    if ($isZip) {
        $zip = new ZipArchive();
        $zip->open($archive, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        foreach ($files as $f) $zip->addFile("$tmp/$f", $f);
        $zip->addFromString('summary.txt', $summary);
        $zip->close();
    } else {
        $tar = new PharData($archive);
        foreach ($files as $f) $tar->addFile("$tmp/$f", $f);
        $tar->addFromString('summary.txt', $summary);
    }

    header('Content-Type: '.($isZip ? 'application/zip' : 'application/x-tar'));
    header('Content-Disposition: attachment; filename="shopify-export'.($isZip ? '.zip' : '.tar').'"');
    header('Content-Length: '.filesize($archive));
    readfile($archive);
} catch (Throwable $e) {
    fail(get_class($e).': '.$e->getMessage().' at '.$e->getFile().':'.$e->getLine());
}
