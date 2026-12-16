<?php
/*
 * Renders the shorts to MP4 with headless Microsoft Edge (the drawing code runs in the page).
 *   php make.php            all videos
 *   php make.php 3 7        only videos 3 and 7
 *   php make.php --covers   a cover picture (JPG) of every video, from the frame in COVERS
 * Files go to out/: dodobazar-short<N>-<slug>.mp4 and cover-<N>.jpg
 */
$dir = __DIR__;
$port = 8012;
$covers = in_array('--covers', $argv, true);
$ids = array_values(array_filter(array_map('intval', array_slice($argv, 1))));
$ids = $ids ?: range(1, 10);
const COVERS = [1 => 2.7, 2 => 2.6, 3 => 2.6, 4 => 3.0, 5 => 2.6, 6 => 2.1, 7 => 2.5, 8 => 13.8, 9 => 2.5, 10 => 21.5];   // before the scene change starts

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

function run(string $edge, string $url, string $out, string $error, int $limit): bool
{
    @unlink($error);
    $profile = sys_get_temp_dir() . '/dodo-short-' . bin2hex(random_bytes(4));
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

$slugs = [1 => 'guess-the-price', 2 => 'used-bike-checklist', 3 => 'car-by-budget', 4 => 'flat-documents', 5 => 'new-or-used',
    6 => 'under-1000-taka', 7 => 'laptop-budget', 8 => 'furnish-for-less', 9 => 'winter-clothes', 10 => 'story-of-a-phone'];
$ok = true;
foreach ($ids as $id) {
    if ($covers) {
        $out = "$dir/out/cover-$id.jpg";
        @unlink($out);
        $good = run($edge, "http://127.0.0.1:$port/index.html?cover=" . COVERS[$id] . "&v=$id", $out, "$dir/out/error-c$id.txt", 60);
    } else {
        $out = "$dir/out/dodobazar-short$id-{$slugs[$id]}.mp4";
        @rename($out, $out . '.old');
        $t = microtime(true);
        $good = run($edge, "http://127.0.0.1:$port/index.html?auto=1&v=$id", $out, "$dir/out/error-$id.txt", 900);
        if ($good) @unlink($out . '.old'); else @rename($out . '.old', $out);
        if ($good) printf("  %.0f s, ", microtime(true) - $t);
    }
    echo $good ? sprintf("%s  %.1f MB\n", basename($out), filesize($out) / 1048576) : basename($out) . " FAILED " . @file_get_contents(dirname($out) . '/error-' . ($covers ? 'c' : '') . "$id.txt") . "\n";
    $ok = $good && $ok;
}
if ($server) proc_terminate($server);
exit($ok ? 0 : 1);
