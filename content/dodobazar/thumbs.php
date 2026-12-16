<?php

// Reel covers (1080x1920): brand green, big headline, a frame of the video. Usage: php thumbs.php [live id]
// Live video id => [video file number, frame second, headline]
$thumbs = [
    5 => [5, 8, 'আইফোনের দাম কত?'],
    6 => [6, 8, 'ফোন কেনার আগে ৫টি চেক'],
    2 => [1, 8, 'বিক্রি করুন একদম ফ্রিতে'],
    7 => [7, 8, '১০ হাজারের নিচে ভালো ফোন'],
    10 => [10, 15, 'ফ্ল্যাট বিক্রি করুন দালাল ছাড়াই'],
    8 => [8, 8, 'বিজ্ঞাপনে ফোন আসছে না?'],
    11 => [11, 15, 'গাড়ি বিক্রি করুন কমিশন ছাড়াই'],
    9 => [9, 8, 'ঘরেই পড়ে আছে হাজার টাকা!'],
    3 => [2, 2, 'যা খুঁজছেন, সব এক জায়গায়'],
    4 => [3, 8, 'পুরনো জিনিস বেচে আয় করুন'],
    1 => [4, 8, 'না দেখে টাকা দেবেন না!'],
];

$edge = 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe';
$out = __DIR__.'/thumbs';
$tmp = sys_get_temp_dir().'/dodo-render';
@mkdir($out);
@mkdir($tmp);
$url = fn ($f) => 'file:///'.str_replace('\\', '/', $f);

foreach ($thumbs as $id => [$n, $t, $head]) {
    if (isset($argv[1]) && (int) $argv[1] !== $id) {
        continue;
    }
    $frame = __DIR__."/frames/v$n-$t.jpg";
    $html = '<!doctype html><html><head><meta charset="utf-8"><style>
*{box-sizing:border-box;margin:0}
html,body{width:1080px;height:1920px;overflow:hidden}
body{background:#149a7c;font-family:"Nirmala UI",sans-serif;display:flex;flex-direction:column;align-items:center;padding:110px 70px 0;color:#fff}
.logo{height:150px;border-radius:24px}
h1{font-size:104px;line-height:1.2;font-weight:800;text-align:center;margin:60px 0 50px;text-shadow:0 6px 20px rgba(0,0,0,.18)}
.shot{width:680px;flex:1;max-height:900px;border-radius:44px;border:14px solid #fff;background:#fff url("'.$url($frame).'") center 35%/cover;box-shadow:0 30px 70px rgba(0,0,0,.28)}
.url{margin:50px 0 110px;background:#ffb703;color:#1c2a2f;font:700 56px "Segoe UI",sans-serif;padding:22px 56px;border-radius:60px}
</style></head><body><img class="logo" src="'.$url(__DIR__.'/logo.png').'"><h1>'.htmlspecialchars($head).'</h1><div class="shot"></div><div class="url">dodobazar.com</div></body></html>';
    $page = "$tmp/thumb-$id.html";
    file_put_contents($page, $html);
    $png = "$out/video-$id.png";
    @unlink($png);
    $proc = proc_open([$edge, '--headless=new', '--disable-extensions', '--hide-scrollbars', '--no-first-run', '--disable-gpu',
        '--allow-file-access-from-files', '--force-device-scale-factor=1', '--user-data-dir='.str_replace('/', '\\', "$tmp/profile"),
        '--window-size=1080,1920', '--screenshot='.str_replace('/', '\\', $png), $url($page)], [1 => ['file', 'NUL', 'w'], 2 => ['file', 'NUL', 'w']], $pipes);
    proc_close($proc);
    echo (is_file($png) ? 'OK ' : 'FAILED ')."video-$id\n";
}
