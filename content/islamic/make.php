<?php
/*
 * Renders the Islamic shorts to MP4 with headless Microsoft Edge (the drawing code runs in the page).
 *   php make.php                 all videos
 *   php make.php 3 7             only videos 3 and 7
 *   php make.php --covers        a cover picture of every video (out/cover-<N>.jpg), from the hook
 *   php make.php --sheet 3       a storyboard of video 3 (out/sheet-3.jpg)
 * Videos go to public/islamic-video/islamic-<NN>-<slug>.mp4 (local only, not uploaded yet).
 */
$dir = __DIR__;
$port = 8013;
$covers = in_array('--covers', $argv, true);
$sheet = in_array('--sheet', $argv, true);
$ids = array_values(array_filter(array_map('intval', array_slice($argv, 1))));
$public = dirname($dir, 2) . '/public/islamic-video';

$meta = [];
foreach (glob("$dir/videos-*.js") as $f) {
    preg_match_all("/id: (\d+), slug: '([^']+)'/", file_get_contents($f), $m, PREG_SET_ORDER);
    foreach ($m as $x) $meta[(int) $x[1]] = $x[2];
}
ksort($meta);
$ids = $ids ?: array_keys($meta);

$edge = null;
foreach (['C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', 'C:/Program Files/Microsoft/Edge/Application/msedge.exe'] as $p) {
    if (is_file($p)) { $edge = $p; break; }
}
if (!$edge) exit("Microsoft Edge was not found.\n");

$server = null;
if (!@fsockopen('127.0.0.1', $port, $e, $s, .5)) {
    $server = proc_open([PHP_BINARY, '-S', '127.0.0.1:' . $port, $dir . '/serve.php'], [['pipe', 'r'], ['file', 'NUL', 'w'], ['file', 'NUL', 'w']], $pipes, $dir);
    usleep(800000);
}
@mkdir($dir . '/out', 0777, true);
@mkdir($public, 0777, true);

function run(string $edge, string $url, string $out, string $error, int $limit): bool
{
    @unlink($error);
    $profile = sys_get_temp_dir() . '/islamic-short-' . bin2hex(random_bytes(4));
    $proc = proc_open([$edge, '--headless=new', '--disable-extensions', '--no-first-run', '--disable-background-timer-throttling',
        '--disable-renderer-backgrounding', '--autoplay-policy=no-user-gesture-required', '--user-data-dir=' . $profile, $url],
        [['pipe', 'r'], ['file', 'NUL', 'w'], ['file', 'NUL', 'w']], $pipes);
    $start = time();
    while (time() - $start < $limit && !is_file($error) && !(is_file($out) && filesize($out) > 0 && time() - filemtime($out) >= 2)) {
        sleep(2);
    }
    exec('powershell -NoProfile -Command "Get-CimInstance Win32_Process -Filter \"Name=\'msedge.exe\'\" | Where-Object { $_.CommandLine -like \'*' . basename($profile) . '*\' } | ForEach-Object { Stop-Process -Id $_.ProcessId -Force -ErrorAction SilentlyContinue }"');
    @proc_terminate($proc);
    exec('rmdir /s /q ' . escapeshellarg(str_replace('/', '\\', $profile)) . ' 2>NUL');
    return is_file($out) && filesize($out) > 0;
}

$ok = true;
foreach ($ids as $id) {
    if ($covers) {
        $out = "$dir/out/cover-$id.jpg";
        @unlink($out);
        $good = run($edge, "http://127.0.0.1:$port/index.html?cover=3.4&v=$id", $out, "$dir/out/error-c$id.txt", 60);
    } elseif ($sheet) {
        $out = "$dir/out/sheet-$id.jpg";
        @unlink($out);
        $good = run($edge, "http://127.0.0.1:$port/index.html?sheet=auto&v=$id&cols=8&q=.2&save=sheet-$id.jpg", $out, "$dir/out/error-s$id.txt", 60);
    } else {
        $out = sprintf('%s/islamic-%02d-%s.mp4', $public, $id, $meta[$id]);
        @rename($out, $out . '.old');
        $t = microtime(true);
        $good = run($edge, "http://127.0.0.1:$port/index.html?auto=1&v=$id", $out, "$dir/out/error-$id.txt", 900);
        if ($good) @unlink($out . '.old'); else @rename($out . '.old', $out);
        if ($good) printf("  %.0f s, ", microtime(true) - $t);
    }
    echo $good ? sprintf("%s  %.1f MB\n", basename($out), filesize($out) / 1048576) : basename($out) . " FAILED " . @file_get_contents("$dir/out/error-" . ($covers ? 'c' : ($sheet ? 's' : '')) . "$id.txt") . "\n";
    $ok = $good && $ok;
}
if ($server) proc_terminate($server);
exit($ok ? 0 : 1);
