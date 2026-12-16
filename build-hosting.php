<?php

// Builds ai-video-hosting.zip: the app with production packages only, without .env,
// videos, logs or tests. Usage: php build-hosting.php

if (PHP_SAPI !== 'cli') {
    exit;
}
$root = __DIR__;
$stage = sys_get_temp_dir().DIRECTORY_SEPARATOR.'ai-video-'.bin2hex(random_bytes(4));
$zipPath = $root.DIRECTORY_SEPARATOR.'ai-video-hosting.zip';

$files = function (string $dir): Generator {
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
    foreach ($iterator as $item) {
        yield str_replace('\\', '/', substr($item->getPathname(), strlen($dir) + 1)) => $item;
    }
};

mkdir($stage);
foreach (['app', 'bootstrap', 'config', 'database', 'public', 'resources', 'routes', 'storage'] as $folder) {
    mkdir("$stage/$folder");
    foreach ($files("$root/$folder") as $name => $item) {
        $path = "$folder/$name";
        if ($item->isDir()) {
            if (! preg_match('~^storage/(app/private|framework/cache/data|framework/testing)/.~', $path)) {
                mkdir("$stage/$path");
            }
            continue;
        }
        $runtime = str_starts_with($path, 'storage/') || str_starts_with($path, 'bootstrap/cache/') || str_ends_with($path, '.sqlite');
        if ((! $runtime || basename($path) === '.gitignore') && is_dir(dirname("$stage/$path"))) {
            copy($item->getPathname(), "$stage/$path");
        }
    }
}
foreach (['artisan', 'composer.json', 'composer.lock', '.env.example', '.htaccess', 'README.md'] as $file) {
    copy("$root/$file", "$stage/$file");
}

passthru('composer install --no-dev --no-interaction --quiet --optimize-autoloader --working-dir='.escapeshellarg($stage), $code);
if ($code !== 0) {
    exit("composer install failed\n");
}
// Composer's package discovery writes these again on first use.
array_map('unlink', glob("$stage/bootstrap/cache/*.php"));

@unlink($zipPath);
$zip = new ZipArchive;
$zip->open($zipPath, ZipArchive::CREATE);
$items = iterator_to_array($files($stage));
foreach ($items as $name => $item) {
    $item->isDir() ? $zip->addEmptyDir($name) : $zip->addFile($item->getPathname(), $name);
}
$zip->close();

foreach (array_reverse($items) as $item) {
    $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
}
rmdir($stage);
printf("ai-video-hosting.zip: %.1f MB, %d files\n", filesize($zipPath) / 1048576, count($items));
