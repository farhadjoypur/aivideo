<?php

// Uploads covers/video-<id>.jpg as the cover of each live video. Usage: php send-covers.php [id]
set_exception_handler(function (Throwable $e) {
    fwrite(STDERR, 'Error: '.$e->getMessage()."\n");
    exit(1);
});
$env = [];
foreach (file(dirname(__DIR__, 2).'/.env', FILE_IGNORE_NEW_LINES) as $line) {
    if (preg_match('/^([A-Z_]+)=(.*)$/', $line, $m)) {
        $env[$m[1]] = trim($m[2], " \"'");
    }
}
$base = rtrim($env['STUDIO_SERVER_URL'], '/').'/api/studio';

foreach (glob(__DIR__.'/covers/video-*.jpg') as $file) {
    $id = (int) preg_replace('/\D/', '', basename($file));
    if (isset($argv[1]) && (int) $argv[1] !== $id) {
        continue;
    }
    $ch = curl_init("$base/videos/$id/thumbnail");
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 120,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer '.$env['STUDIO_SERVER_TOKEN'], 'Accept: application/json'],
        CURLOPT_POSTFIELDS => ['thumbnail' => new CURLFile($file, 'image/jpeg')],
    ]);
    $out = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($code !== 200) {
        throw new RuntimeException("video $id: HTTP $code ".substr(strip_tags((string) $out), 0, 200));
    }
    echo "OK video $id\n";
}
