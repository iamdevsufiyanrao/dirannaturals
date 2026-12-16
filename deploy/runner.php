<?php
// Temporary deploy helper for hosts without SSH. Upload, use, then DELETE.
// Every request must send key=<secret> (POST).
declare(strict_types=1);
set_time_limit(0);
ini_set('memory_limit', '512M');
header('Content-Type: application/json');

const SECRET = '__SECRET__';
const HOME = '/home3/dirannaturals';

if (!hash_equals(SECRET, (string) ($_POST['key'] ?? ''))) {
    http_response_code(404);
    exit;
}

function inHome(string $path): string
{
    $path = str_starts_with($path, '/') ? $path : HOME.'/'.$path;
    if (!str_starts_with($path, HOME.'/') || str_contains($path, '..')) {
        throw new RuntimeException("Path outside home: $path");
    }
    return $path;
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

function copyTree(string $from, string $to): void
{
    if (is_dir($from)) {
        @mkdir($to, 0755, true);
        foreach (scandir($from) as $item) {
            if ($item !== '.' && $item !== '..') copyTree("$from/$item", "$to/$item");
        }
    } else {
        copy($from, $to);
    }
}

$action = $_POST['action'] ?? '';
$result = ['ok' => true];

try {
    switch ($action) {
        case 'info':
            $result += [
                'php' => PHP_VERSION,
                'sapi' => PHP_SAPI,
                'ext' => get_loaded_extensions(),
                'disabled' => ini_get('disable_functions'),
                'symlink' => function_exists('symlink'),
            ];
            break;

        case 'extract':
            $archive = inHome($_POST['archive']);
            $dest = inHome($_POST['dest']);
            @mkdir($dest, 0755, true);
            (new PharData($archive))->extractTo($dest, null, true);
            $result['files'] = iterator_count(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dest, FilesystemIterator::SKIP_DOTS)));
            break;

        case 'write':
            $file = inHome($_POST['path']);
            @mkdir(dirname($file), 0755, true);
            file_put_contents($file, $_POST['content']);
            if (!empty($_POST['mode'])) chmod($file, octdec($_POST['mode']));
            $result['bytes'] = filesize($file);
            break;

        case 'read':
            $result['content'] = file_get_contents(inHome($_POST['path']));
            break;

        case 'ls':
            $dir = inHome($_POST['path']);
            $result['items'] = array_values(array_diff(scandir($dir), ['.', '..']));
            break;

        case 'rm':
            rmrf(inHome($_POST['path']));
            break;

        case 'rename':
            $result['ok'] = rename(inHome($_POST['from']), inHome($_POST['to']));
            break;

        case 'copy':
            copyTree(inHome($_POST['from']), inHome($_POST['to']));
            break;

        case 'mkdir':
            $dir = inHome($_POST['path']);
            $result['ok'] = is_dir($dir) || mkdir($dir, 0755, true);
            break;

        case 'symlink':
            $link = inHome($_POST['link']);
            if (is_link($link)) unlink($link);
            $result['ok'] = symlink(inHome($_POST['target']), $link);
            break;

        case 'artisan':
            $api = inHome($_POST['app']);
            chdir($api);
            require $api.'/vendor/autoload.php';
            $app = require $api.'/bootstrap/app.php';
            $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
            $kernel->bootstrap();
            $output = new Symfony\Component\Console\Output\BufferedOutput();
            $args = json_decode($_POST['args'] ?? '{}', true) ?: [];
            $result['status'] = $kernel->call($_POST['command'], $args, $output);
            $result['output'] = $output->fetch();
            $result['ok'] = $result['status'] === 0;
            break;

        default:
            throw new RuntimeException('Unknown action');
    }
} catch (Throwable $e) {
    $result = ['ok' => false, 'error' => get_class($e).': '.$e->getMessage(), 'at' => $e->getFile().':'.$e->getLine()];
}

echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
