<?php
// Schedules the slider/<set>-*.png pictures as one Facebook photo post, each picture with its own text
// and link from slider/<set>-captions.json. Usage: php send-slider.php <set> <YYYY-MM-DDTHH:MM> <text file> [--replace]
// --replace swaps a not-yet-posted post with the same time and first line for this one.
set_exception_handler(function (Throwable $e) { fwrite(STDERR, 'Error: '.$e->getMessage()."\n"); exit(1); });
[$_, $set, $time, $textFile] = $argv;
$env = [];
foreach (file(dirname(__DIR__, 2).'/.env', FILE_IGNORE_NEW_LINES) as $line) {
    if (preg_match('/^([A-Z_]+)=(.*)$/', $line, $m)) { $env[$m[1]] = trim($m[2], " \"'"); }
}
$base = rtrim($env['STUDIO_SERVER_URL'], '/').'/api/studio';
$call = function (string $path, ?array $fields = null) use ($base, $env) {
    $ch = curl_init("$base/$path");
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 180,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer '.$env['STUDIO_SERVER_TOKEN'], 'Accept: application/json']]);
    if ($fields !== null) { curl_setopt($ch, CURLOPT_POSTFIELDS, $fields); }
    $out = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    if ($code !== 200) { throw new RuntimeException("HTTP $code ".substr(strip_tags((string) $out), 0, 300)); }
    return json_decode($out, true);
};
// Only the DoDoBazar Page, never another Page connected to the same app.
$pages = array_values(array_filter($call('channels'), fn ($c) => $c['platform'] === 'facebook' && stripos(str_replace(' ', '', $c['name']), 'dodobazar') !== false));
if (! $pages) { throw new RuntimeException('DoDo Bazar Page is not connected on the live site.'); }
$fields = ['time' => $time, 'description' => trim(file_get_contents($textFile))];
foreach ($pages as $i => $c) { $fields["channels[$i]"] = $c['id']; }
$files = glob(__DIR__."/slider/$set-*.png");
sort($files);
$captions = json_decode((string) @file_get_contents(__DIR__."/slider/$set-captions.json"), true) ?: [];
foreach ($files as $i => $f) {
    $fields["images[$i]"] = new CURLFile($f, 'image/png');
    $fields["image_captions[$i]"] = $captions[$i] ?? '';
}
if (in_array('--replace', $argv, true)) { $fields['replace'] = 1; }
$res = $call('posts', $fields);
echo 'Scheduled '.count($files).' pictures on '.implode(', ', array_column($pages, 'name')).' at '.$time.', post ids '.implode(',', $res['posts'])."\n";
