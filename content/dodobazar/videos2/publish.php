<?php
/*
 * Sends the shorts to the live AI Video site and schedules them.
 *   php publish.php prepare     out/final/*.mp4: same picture, sound brought to -14 LUFS (social media loudness)
 *   php publish.php upload      upload out/final/*.mp4 (title, description, tags, AI label); ids kept in published.json
 *   php publish.php covers      send out/cover-<n>.jpg as the cover of each uploaded video
 *   php publish.php schedule    YouTube Shorts from YT_FIRST at 19:00, Facebook Reels from FB_FIRST at 20:00, one a day
 * Every step can be run again: what is done already is skipped (the server also refuses doubles).
 */
set_exception_handler(function (Throwable $e) { fwrite(STDERR, 'Error: '.$e->getMessage()."\n"); exit(1); });
const ORDER = [1, 9, 3, 2, 6, 4, 7, 5, 8, 10];
const YT_FIRST = '2026-12-28 19:00';
const FB_FIRST = '2027-01-09 20:00';
const SITE = 'https://www.dodobazar.com';

$meta = [
    1 => ['দাম আন্দাজ করুন! iPhone 12, Vivo S19 Pro, iPhone 16 Plus 📱 কয়টা মিলল?',
        "৩টা ফোন, প্রতিটায় ৩ সেকেন্ড। দামগুলো DoDoBazar-এর আসল বিজ্ঞাপন থেকে নেওয়া (ব্যবহৃত ফোন)।\n\nকয়টা মিলল? কমেন্টে লিখুন 👇",
        'মোবাইল', 'dodobazar, ডুডুবাজার, মোবাইল কেনা বেচা, পুরাতন মোবাইল, ব্যবহৃত ফোন, iphone price in bangladesh, ফোনের দাম, used phone bd'],
    2 => ['পুরনো বাইক কেনার আগে এই ৪টা জিনিস দেখুন 🏍️',
        "সেকেন্ড হ্যান্ড বাইক কেনার আগে: কাগজপত্র, ইঞ্জিন ও চেসিস নম্বর, মালিকানা বদল আর টেস্ট রাইড।\n\nশেষে বাজেট অনুযায়ী ৫টা বাইকের আসল বিজ্ঞাপন, ৫৮ হাজার থেকে ১.৪৬ লাখ টাকা।\n\nআপনি কোন বাইক চালান? কমেন্টে লিখুন।",
        'বাইক', 'dodobazar, ডুডুবাজার, বাইক কেনা বেচা, পুরাতন বাইক, সেকেন্ড হ্যান্ড বাইক, used bike bd, bike price in bangladesh, মোটরসাইকেল'],
    3 => ['কত টাকায় কোন গাড়ি? ২১ লাখ থেকে ৮০ লাখ 🚗',
        "বাজেট অনুযায়ী ৫টা গাড়ি, DoDoBazar-এর আসল বিজ্ঞাপন থেকে: MG ZS, Toyota Corolla Hybrid, Voxy, Corolla Cross আর Honda CR-V।\n\nকেনার আগে মিলিয়ে নিন: রেজিস্ট্রেশন, ট্যাক্স টোকেন, ফিটনেস, ইন্স্যুরেন্স আর টেস্ট ড্রাইভ।\n\nআপনার বাজেট কত? কমেন্টে লিখুন।",
        'গাড়ি', 'dodobazar, ডুডুবাজার, গাড়ি কেনা বেচা, পুরাতন গাড়ি, used car bd, car price in bangladesh, toyota, কার'],
    4 => ['ফ্ল্যাট কেনার আগে এই ৫টা কাগজ দেখে নিন 🏢',
        "দলিল ও বায়া দলিল, খতিয়ান ও নামজারি, খাজনার রশিদ, অনুমোদিত নকশা, আর দায়মুক্ত কি না। দরকার হলে আইনজীবীর পরামর্শ নিন।\n\nশেষে ঢাকার ৩টা ফ্ল্যাটের আসল বিজ্ঞাপন।\n\nভিডিওটা সেভ করে রাখুন, কাজে লাগবে।",
        'ফ্ল্যাট', 'dodobazar, ডুডুবাজার, ফ্ল্যাট কেনা বেচা, ফ্ল্যাট কেনার নিয়ম, flat price dhaka, জমির কাগজ, দলিল, নামজারি'],
    5 => ['নতুন না পুরাতন? কোনটা কিনবেন 🤔',
        "৫টা আসল জিনিস, ৫টা উত্তর: ফোন, মনিটর, পাওয়ার ব্যাংক, ডেস্কটপ পিসি আর শিশুর দোলনা।\n\nআপনি কোনটা পুরাতন কিনতে রাজি? কমেন্টে লিখুন।",
        'নতুনপুরাতন', 'dodobazar, ডুডুবাজার, নতুন ও পুরাতন, কেনা বেচা, ব্যবহৃত জিনিস, সেকেন্ড হ্যান্ড, buy sell bangladesh'],
    6 => ['১০০০ টাকার নিচে কী কী পাওয়া যায়? 🛍️',
        "হুডি, জামদানি শাড়ি, নেকব্যান্ড, থ্রি-পিস, চার্জার, সবজি কাটার, কানের দুল আর বাচ্চাদের ট্রাইসাইকেল। সবগুলো DoDoBazar-এর আসল বিজ্ঞাপন, দাম ৩৯৯ থেকে ৯৯৯ টাকা।\n\nকোনটা আপনার সবচেয়ে পছন্দ হলো?",
        'সুলভমূল্য', 'dodobazar, ডুডুবাজার, সুলভ মূল্যে, কম দামে, অনলাইন শপিং বাংলাদেশ, ১০০০ টাকার নিচে, কেনা বেচা'],
    7 => ['৩০ হাজারের নিচে ল্যাপটপ? আসল দাম দেখুন 💻',
        "ব্যবহৃত ল্যাপটপের আসল বিজ্ঞাপন: ASUS ১৫ হাজার, HP ২৫ হাজার, Dell Latitude ২৭ হাজার, Core i7 সাড়ে ৩৬ হাজার, HP 250 G10 ৪২ হাজার।\n\nকেনার আগে ব্যাটারি, কিবোর্ড আর চার্জার দেখে নিন।\n\nস্টুডেন্ট বন্ধুকে পাঠিয়ে দিন।",
        'ল্যাপটপ', 'dodobazar, ডুডুবাজার, ল্যাপটপ কেনা বেচা, পুরাতন ল্যাপটপ, used laptop bd, laptop price in bangladesh, student laptop'],
    8 => ['নতুন বাসা, ফাঁকা ঘর? কম খরচে সাজান 🛋️',
        "টেবিল-চেয়ার, অটবি টেবিল, সেগুন কাঠের ডাইনিং টেবিল, পানির ফিল্টার আর সেগুন কাঠের সোফা। সব মিলিয়ে ৳৬১,৫০০, DoDoBazar-এর আসল বিজ্ঞাপন থেকে।\n\nপুরনো ফার্নিচার থাকলে বেচে দিন, বিজ্ঞাপন ফ্রি।",
        'ফার্নিচার', 'dodobazar, ডুডুবাজার, ফার্নিচার কেনা বেচা, পুরাতন ফার্নিচার, used furniture bd, সেগুন কাঠ, নতুন বাসা'],
    9 => ['শীতের পোশাক মাত্র ৳৬০০ থেকে 🧥',
        "জ্যাকেট, হুডি, ওভারকোট, কার্ডিগান আর পশমিনা শাল। ছেলে-মেয়ে সবার জন্য, সারা দেশের বিক্রেতাদের আসল বিজ্ঞাপন।\n\nআপনার এলাকায় শীত কেমন পড়েছে? কমেন্টে লিখুন।",
        'শীতেরপোশাক', 'dodobazar, ডুডুবাজার, শীতের পোশাক, জ্যাকেট, হুডি, শাল, winter collection bd, কম দামে'],
    10 => ['একটা পুরনো ফোনের গল্প ❤️',
        "রাহাতের পুরনো ফোন ড্রয়ারে পড়ে ছিল। বিজ্ঞাপন দিলেন, সুমি কিনলেন। একজনের পুরাতন, আরেকজনের নতুন। (কাল্পনিক গল্প)\n\nআপনার ঘরেও কি এমন কিছু পড়ে আছে?",
        'কেনাবেচা', 'dodobazar, ডুডুবাজার, কেনা বেচা, পুরাতন মোবাইল বিক্রি, ফ্রি বিজ্ঞাপন, buy sell bangladesh'],
];
$youtube = fn (int $n) => $meta[$n][1]."\n\nকিনুন বা বেচুন, বিজ্ঞাপন ফ্রি: ".SITE."\n\n#Shorts #{$meta[$n][2]} #DoDoBazar #ডুডুবাজার";
$facebook = fn (int $n) => $meta[$n][1]."\n\n#{$meta[$n][2]} #DoDoBazar #ডুডুবাজার";

$dir = __DIR__;
$env = [];
foreach (file(dirname($dir, 3).'/.env', FILE_IGNORE_NEW_LINES) as $line) {
    if (preg_match('/^([A-Z_]+)=(.*)$/', $line, $m)) { $env[$m[1]] = trim($m[2], " \"'"); }
}
$base = rtrim($env['STUDIO_SERVER_URL'], '/').'/api/studio';
$token = $env['STUDIO_SERVER_TOKEN'];
$state = is_file("$dir/published.json") ? json_decode(file_get_contents("$dir/published.json"), true) : [];
$save = function () use (&$state, $dir) { file_put_contents("$dir/published.json", json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)); };

function api(string $url, string $token, $body = null, string $type = 'json'): array
{
    $ch = curl_init($url);
    $headers = ['Authorization: Bearer '.$token, 'Accept: application/json'];
    $opts = [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 300];
    if ($body !== null) {
        $opts[CURLOPT_POST] = true;
        if ($type === 'json') { $headers[] = 'Content-Type: application/json'; $opts[CURLOPT_POSTFIELDS] = json_encode($body, JSON_UNESCAPED_UNICODE); }
        elseif ($type === 'raw') { $headers[] = 'Content-Type: application/octet-stream'; $opts[CURLOPT_POSTFIELDS] = $body; }
        else { $opts[CURLOPT_POSTFIELDS] = $body; }                               // multipart
    }
    $opts[CURLOPT_HTTPHEADER] = $headers;
    curl_setopt_array($ch, $opts);
    $out = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    if ($out === false) { throw new RuntimeException("connection: $err"); }
    $json = json_decode($out, true);
    if ($code < 200 || $code >= 300 || ! is_array($json)) { throw new RuntimeException("HTTP $code: ".($json['message'] ?? substr(strip_tags($out), 0, 300))); }
    return $json;
}
$file = fn (int $n, string $sub = 'out') => (glob("$dir/$sub/dodobazar-short$n-*.mp4") ?: [null])[0];

switch ($argv[1] ?? '') {
    case 'prepare':
        @mkdir("$dir/out/final");
        foreach (ORDER as $n) {
            $src = $file($n) ?? throw new RuntimeException("video $n is not rendered");
            $dst = "$dir/out/final/".basename($src);
            $cmd = 'ffmpeg -v error -y -i '.escapeshellarg($src).' -c:v copy -af loudnorm=I=-14:TP=-1.5:LRA=11 -ar 48000 -c:a aac -b:a 192k -movflags +faststart '.escapeshellarg($dst);
            exec($cmd, $o, $rc);
            if ($rc) { throw new RuntimeException("ffmpeg failed for $n"); }
            echo basename($dst), ' ', round(filesize($dst) / 1048576, 1), " MB\n";
        }
        break;

    case 'upload':
        foreach (ORDER as $n) {
            if (! empty($state[$n]['video'])) { echo "video $n already uploaded: {$state[$n]['video']}\n"; continue; }
            $path = $file($n, 'out/final') ?? throw new RuntimeException("run prepare first ($n)");
            $probe = json_decode(shell_exec('ffprobe -v error -select_streams v:0 -show_entries stream=width,height:format=duration -of json '.escapeshellarg($path)), true);
            $size = filesize($path);
            $start = api("$base/upload", $token, ['name' => basename($path), 'size' => $size, 'title' => mb_substr($meta[$n][0], 0, 100),
                'description' => $youtube($n), 'tags' => $meta[$n][3], 'is_ai' => true, 'duration' => (int) round($probe['format']['duration']),
                'width' => $probe['streams'][0]['width'], 'height' => $probe['streams'][0]['height']]);
            $fh = fopen($path, 'rb'); $offset = 0; $tries = 0;
            while ($offset < $size) {
                fseek($fh, $offset);
                $chunk = fread($fh, $start['chunk']);
                try { $next = api("$base/upload/{$start['id']}/chunk?offset=$offset", $token, $chunk, 'raw')['offset']; }
                catch (RuntimeException $e) { if (! str_starts_with($e->getMessage(), 'connection')) { throw $e; } $next = $offset; }
                $tries = $next > $offset ? 0 : $tries + 1;
                if ($tries > 4) { throw new RuntimeException("video $n: the connection keeps dropping"); }
                $offset = $next;
            }
            fclose($fh);
            api("$base/upload/{$start['id']}/finish", $token, []);
            $state[$n] = ['video' => $start['id']];
            $save();
            echo "video $n -> live video {$start['id']} (".round($size / 1048576, 1)." MB)\n";
        }
        break;

    case 'covers':
        foreach (ORDER as $n) {
            $id = $state[$n]['video'] ?? null; $img = "$dir/out/cover-$n.jpg";
            if (! $id || ! is_file($img)) { echo "skip $n\n"; continue; }
            api("$base/videos/$id/thumbnail", $token, ['thumbnail' => new CURLFile($img, 'image/jpeg')], 'multipart');
            echo "cover $n -> video $id\n";
        }
        break;

    case 'schedule':
        $channels = api("$base/channels", $token);
        $pick = fn (string $platform) => (array_values(array_filter($channels, fn ($c) => $c['platform'] === $platform && stripos(str_replace(' ', '', $c['name']), 'dodobazar') !== false))[0]['id'] ?? null)
            ?? throw new RuntimeException("no DoDoBazar $platform channel");
        $yt = $pick('youtube'); $fb = $pick('facebook');
        $ytDay = new DateTime(YT_FIRST, new DateTimeZone('Asia/Dhaka'));
        $fbDay = new DateTime(FB_FIRST, new DateTimeZone('Asia/Dhaka'));
        foreach (ORDER as $n) {
            $id = $state[$n]['video'] ?? throw new RuntimeException("video $n is not uploaded");
            if (empty($state[$n]['yt'])) {
                $r = api("$base/videos/$id/posts", $token, ['channels' => [$yt], 'time' => $ytDay->format('Y-m-d\TH:i'), 'description' => $youtube($n)]);
                $state[$n]['yt'] = $ytDay->format('Y-m-d H:i').' post '.implode(',', $r['posts']); $save();
            }
            if (empty($state[$n]['fb'])) {
                $r = api("$base/videos/$id/posts", $token, ['channels' => [$fb], 'time' => $fbDay->format('Y-m-d\TH:i'), 'description' => $facebook($n),
                    'first_comment' => "দাম, ছবি আর বিক্রেতার সাথে কথা বলতে: ".SITE."\nবিজ্ঞাপন দেওয়া একদম ফ্রি।"]);
                $state[$n]['fb'] = $fbDay->format('Y-m-d H:i').' post '.implode(',', $r['posts']); $save();
            }
            echo "video $n: YouTube {$state[$n]['yt']} | Facebook {$state[$n]['fb']}\n";
            $ytDay->modify('+1 day'); $fbDay->modify('+1 day');
        }
        break;

    default:
        echo "php publish.php prepare|upload|covers|schedule\n";
}
