<?php
/*
 * Local helper for making the Islamic shorts (used by make.php):
 *   php -S 127.0.0.1:8013 serve.php
 * Serves this folder and saves what the render page sends (POST /save?name=…) into out/.
 * Only for this computer – never upload it to the server.
 */
$root = str_replace('\\', '/', __DIR__);
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path === '/save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = basename((string) ($_GET['name'] ?? ''));
    if (!preg_match('/^[a-z0-9._-]+\.(mp4|webm|txt|png|jpg)$/i', $name)) {
        http_response_code(400);
        exit('bad name');
    }
    $to = str_ends_with($name, '.mp4') ? dirname($root, 2) . '/public/islamic-video' : $root . '/out';   // finished videos go to public/islamic-video
    @mkdir($to, 0777, true);
    echo 'saved ' . file_put_contents($to . '/' . $name, file_get_contents('php://input'));
    return true;
}
$file = realpath($root . ($path === '/' ? '/index.html' : $path));
if (!$file || !str_starts_with(str_replace('\\', '/', $file), $root) || !is_file($file)) {
    http_response_code(404);
    exit('not found');
}
$types = ['html' => 'text/html; charset=utf-8', 'js' => 'text/javascript; charset=utf-8', 'json' => 'application/json', 'mp3' => 'audio/mpeg', 'mp4' => 'video/mp4', 'png' => 'image/png', 'webp' => 'image/webp', 'jpg' => 'image/jpeg'];
header('Content-Type: ' . ($types[pathinfo($file, PATHINFO_EXTENSION)] ?? 'application/octet-stream'));
header('Cache-Control: no-store');
readfile($file);
return true;
