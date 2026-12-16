<?php
// Schedules the DoDoBazar videos as YouTube Shorts, one a day, in the order of plan.php.
// Usage: php schedule-shorts.php <first YYYY-MM-DD> [HH:MM, default 19:00]
set_exception_handler(function (Throwable $e) { fwrite(STDERR, 'Error: '.$e->getMessage()."\n"); exit(1); });
$plan = require __DIR__.'/plan.php';
$day = new DateTime($argv[1] ?? throw new RuntimeException('Give the first date.'), new DateTimeZone('Asia/Dhaka'));
[$h, $m] = explode(':', $argv[2] ?? '19:00');
$env = [];
foreach (file(dirname(__DIR__, 2).'/.env', FILE_IGNORE_NEW_LINES) as $line) {
    if (preg_match('/^([A-Z_]+)=(.*)$/', $line, $x)) { $env[$x[1]] = trim($x[2], " \"'"); }
}
$base = rtrim($env['STUDIO_SERVER_URL'], '/').'/api/studio';
$call = function (string $path, ?array $fields = null) use ($base, $env) {
    $ch = curl_init("$base/$path");
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 60,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer '.$env['STUDIO_SERVER_TOKEN'], 'Accept: application/json']]);
    if ($fields !== null) { curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($fields)); }
    $out = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    if ($code !== 200) { throw new RuntimeException("$path: HTTP $code ".substr(strip_tags((string) $out), 0, 300)); }
    return json_decode($out, true);
};
// Only the DoDoBazar YouTube channel.
$yt = array_values(array_filter($call('channels'), fn ($c) => $c['platform'] === 'youtube' && stripos(str_replace(' ', '', $c['name']), 'dodobazar') !== false));
if (! $yt) { throw new RuntimeException('DoDo Bazar YouTube channel is not connected.'); }
foreach ($plan['videos'] as $id => $caption) {
    $day->setTime((int) $h, (int) $m);
    $res = $call("videos/$id/posts", ['channels' => [$yt[0]['id']], 'time' => $day->format('Y-m-d\TH:i'),
        'description' => trim($caption)."\n\n#Shorts #DoDoBazar #ডুডুবাজার"]);
    echo $day->format('Y-m-d H:i')." video $id -> post ".implode(',', $res['posts'])."\n";
    $day->modify('+1 day');
}
