<?php

// Sends plan.php to the live site: a video on day 1, a picture post on day 2, and so on.
// Usage: php schedule.php <first day YYYY-MM-DD or "now"> [channel ids, comma separated] [--dry]
// Without channel ids it uses every connected Facebook Page. Sending twice changes nothing.
// Errors print their message only, never a stack trace with the token in it.
set_exception_handler(function (Throwable $e) {
    fwrite(STDERR, 'Error: '.$e->getMessage()."\n");
    exit(1);
});
$plan = require __DIR__.'/plan.php';
$dry = in_array('--dry', $argv, true);
$args = array_values(array_filter(array_slice($argv, 1), fn ($a) => $a !== '--dry'));
// "now": the first post goes out in a few minutes, the rest from tomorrow at the plan time.
$now = ($args[0] ?? '') === 'now';
$first = new DateTimeImmutable($now ? 'today' : ($args[0] ?? 'tomorrow'), new DateTimeZone('Asia/Dhaka'));

$env = [];
foreach (file(dirname(__DIR__, 2).'/.env', FILE_IGNORE_NEW_LINES) as $line) {
    if (preg_match('/^([A-Z_]+)=(.*)$/', $line, $m)) {
        $env[$m[1]] = trim($m[2], " \"'");
    }
}
$base = rtrim($env['STUDIO_SERVER_URL'], '/').'/api/studio';

function api(string $method, string $url, string $token, array $fields = [], bool $multipart = false): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 120,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer '.$token, 'Accept: application/json'],
    ]);
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $multipart ? $fields : http_build_query($fields));
    }
    $out = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $json = json_decode((string) $out, true);
    if ($code !== 200 || ! is_array($json)) {
        $error = $json['message'] ?? substr(strip_tags((string) $out), 0, 200);
        throw new RuntimeException("HTTP $code: $error".(isset($json['errors']) ? ' '.json_encode($json['errors'], JSON_UNESCAPED_UNICODE) : ''));
    }

    return $json;
}

$channels = $dry ? [['id' => 0, 'platform' => 'facebook', 'name' => '(dry run)']] : api('GET', "$base/channels", $env['STUDIO_SERVER_TOKEN']);
// Only the DoDoBazar Page, never another Page connected to the same app.
$pages = array_values(array_filter($channels, fn ($c) => $c['platform'] === 'facebook' && ($dry || stripos(str_replace(' ', '', $c['name']), 'dodobazar') !== false)));
if (isset($args[1])) {
    $pages = array_values(array_filter($pages, fn ($c) => in_array($c['id'], array_map('intval', explode(',', $args[1])), true)));
}
if (! $pages) {
    exit("No connected Facebook Page on the live site. Connect one on the Channels page first.\n");
}
echo 'Pages: '.implode(', ', array_map(fn ($c) => "{$c['id']} {$c['name']}", $pages))."\n";
$ids = array_column($pages, 'id');

$videos = $plan['videos'];
$posts = $plan['posts'];
$day = 0;
while ($videos || $posts) {
    $when = $now && $day === 0
        ? (new DateTimeImmutable('+3 minutes', new DateTimeZone('Asia/Dhaka')))->format('Y-m-d\\TH:i')
        : $first->modify("+$day days")->format('Y-m-d').'T'.$plan['time'];
    if ($day % 2 === 0 && $videos) {
        $id = array_key_first($videos);
        $caption = $videos[$id];
        unset($videos[$id]);
        echo "$when video $id: ".strtok($caption, "\n")."\n";
        if (! $dry) {
            $fields = ['time' => $when, 'description' => $caption];
            foreach ($ids as $i => $channel) {
                $fields["channels[$i]"] = $channel;
            }
            api('POST', "$base/videos/$id/posts", $env['STUDIO_SERVER_TOKEN'], $fields);
        }
    } elseif ($posts) {
        $post = array_shift($posts);
        echo "$when picture {$post['slug']}: {$post['head']}\n";
        if (! $dry) {
            $fields = ['time' => $when, 'description' => $post['text'], 'images[0]' => new CURLFile(__DIR__."/images/{$post['slug']}.png", 'image/png')];
            foreach ($ids as $i => $channel) {
                $fields["channels[$i]"] = $channel;
            }
            api('POST', "$base/posts", $env['STUDIO_SERVER_TOKEN'], $fields, true);
        }
    }
    $day++;
}
echo $dry ? "Dry run, nothing sent.\n" : "Done.\n";
