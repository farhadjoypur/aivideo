<?php

// Multi-photo "slider" posts from real DoDoBazar ads: a cover, one numbered card per ad, a closing card.
// The sets are in sliders.php. Each picture also gets its own text with the ad link (slider/<set>-captions.json),
// and slider/<set>.txt holds the post text. Usage: php slider.php [set ...]   (no set: all of them)
$sets = require __DIR__.'/sliders.php';
$only = array_slice($argv, 1) ?: array_keys($sets);

$edge = 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe';
$out = __DIR__.'/slider';
$tmp = sys_get_temp_dir().'/dodo-render';
@mkdir($out);
@mkdir($tmp);
$url = fn ($f) => 'file:///'.str_replace('\\', '/', $f);
$e = fn ($s) => htmlspecialchars($s, ENT_QUOTES);
$logo = $url(__DIR__.'/logo.png');

$css = '*{box-sizing:border-box;margin:0}html,body{width:1080px;height:1350px;overflow:hidden;background:#fff}
body{font-family:"Nirmala UI",sans-serif;color:#1c2a2f;display:flex;flex-direction:column;padding:56px 64px 0}
.top{display:flex;justify-content:space-between;align-items:center}.top img{height:92px;border-radius:16px}
.chip{font-size:32px;font-weight:700;color:#149a7c;background:#e9f6f2;padding:10px 28px;border-radius:40px}
.num{position:absolute;left:24px;top:24px;width:96px;height:96px;border-radius:50%;background:#ffb703;font-size:56px;font-weight:800;display:flex;align-items:center;justify-content:center;box-shadow:0 4px 12px rgba(0,0,0,.2)}
.photo{position:relative;margin-top:36px;height:720px;border-radius:32px;background:#f3f7f6 center/contain no-repeat}
.title{font-size:56px;font-weight:800;margin-top:34px;font-family:"Segoe UI","Nirmala UI",sans-serif}
.price{font-size:92px;font-weight:800;color:#149a7c;line-height:1.15}
.loc{font-size:36px;color:#5a6a70}
.foot{margin:auto -64px 0;height:110px;padding:0 64px;border-top:2px solid #edf2f1;display:flex;justify-content:space-between;align-items:center}
.foot span{font-size:30px;color:#5a6a70;font-weight:600}.foot b{font:700 40px "Segoe UI",sans-serif;color:#149a7c}
.big{flex:1;display:flex;flex-direction:column;justify-content:center}
.big h1{font-size:104px;line-height:1.2;font-weight:800}.bar{width:110px;height:10px;border-radius:5px;background:#149a7c;margin:34px 0 26px}
.big p{font-size:42px;color:#5a6a70;line-height:1.4}.cta{margin-top:50px;align-self:flex-start;background:#ffb703;font-size:44px;font-weight:800;padding:20px 44px;border-radius:60px}';

$bn = fn ($n) => str_replace(range(0, 9), ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'], (string) $n);
// Taka the Bangladeshi way: 12,50,000; big property prices in lakh or crore.
$taka = function (int $n) use ($bn) {
    if ($n >= 10000000) {
        return '৳'.$bn(rtrim(rtrim(number_format($n / 10000000, 2), '0'), '.')).' কোটি';
    }
    $s = (string) $n;
    if (strlen($s) > 3) {
        $s = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', substr($s, 0, -3)).','.substr($s, -3);
    }

    return '৳'.$bn($s);
};
$foot = '<div class="foot"><span>ফ্রি বিজ্ঞাপন, সারা বাংলাদেশে</span><b>dodobazar.com</b></div>';
$top = fn ($chip) => '<div class="top"><img src="'.$logo.'"><div class="chip">'.$e($chip).'</div></div>';
$big = fn ($h) => mb_strlen($h) > 24 ? ' style="font-size:88px"' : '';

foreach ($only as $set) {
    $d = $sets[$set] ?? exit("Unknown set $set\n");
    $categoryLink = 'https://www.dodobazar.com/bn/search?sort=newest&category='.$d['cat'];
    [$cover, $closing] = [$d['cover'], $d['closing']];
    $pages = ['00' => $top($d['chip']).'<div class="big"><h1'.$big($cover[0]).'>'.$e($cover[0]).'</h1><div class="bar"></div><p>'.$e($cover[1]).'</p><div class="cta">সোয়াইপ করুন →</div></div>'.$foot];
    $captions = [$cover[0]."\n\n{$d['all']}: $categoryLink"];
    foreach ($d['ads'] as $i => [$title, $price, $cond, $loc, $img, $slug]) {
        $link = 'https://www.dodobazar.com/bn/product-detail/'.$slug;
        $captions[] = $bn($i + 1).". $title, {$taka($price)} ({$cond})\n📍 $loc\n\nবিস্তারিত দেখুন ও বিক্রেতার সাথে কথা বলুন:\n$link";
        $pages[sprintf('%02d', $i + 1)] = $top($cond).'<div class="photo" style="background-image:url(\'https://www.dodobazar.com/assets/img/adPost/'.$img.'\')"><div class="num">'.$bn($i + 1).'</div></div>'
            .'<div class="title"'.(mb_strlen($title) > 24 ? ' style="font-size:46px"' : '').'>'.$e($title).'</div><div class="price">'.$e($taka($price)).'</div><div class="loc">📍 '.$e($loc).'</div>'.$foot;
    }
    $captions[] = $closing[0]."\n\nফ্রি বিজ্ঞাপন দিন: https://www.dodobazar.com";
    file_put_contents("$out/$set-captions.json", json_encode($captions, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
    if (! is_file("$out/$set.txt")) {
        file_put_contents("$out/$set.txt", $d['post']."\n\nযে ছবিতে ট্যাপ করবেন, নিচে সেই বিজ্ঞাপনের লিংক পাবেন।\n\nকোনটা আপনার পছন্দ? নম্বর লিখে কমেন্ট করুন 👇\n\n{$d['all']}: $categoryLink\n");
    }
    $pages['99'] = $top('ফ্রি বিজ্ঞাপন').'<div class="big"><h1'.$big($closing[0]).'>'.$e($closing[0]).'</h1><div class="bar"></div><p>'.$e($closing[1]).'</p><div class="cta">dodobazar.com</div></div>'.$foot;
    array_map('unlink', glob("$out/$set-[0-9][0-9].png"));

    foreach ($pages as $n => $body) {
        $page = "$tmp/slider-$set-$n.html";
        file_put_contents($page, '<!doctype html><html><head><meta charset="utf-8"><style>'.$css.'</style></head><body>'.$body.'</body></html>');
        $png = "$out/$set-$n.png";
        @unlink($png);
        $proc = proc_open([$edge, '--headless=new', '--disable-extensions', '--hide-scrollbars', '--no-first-run', '--disable-gpu',
            '--allow-file-access-from-files', '--force-device-scale-factor=1', '--virtual-time-budget=8000', '--user-data-dir='.str_replace('/', '\\', "$tmp/profile"),
            '--window-size=1080,1350', '--screenshot='.str_replace('/', '\\', $png), $url($page)], [1 => ['file', 'NUL', 'w'], 2 => ['file', 'NUL', 'w']], $pipes);
        proc_close($proc);
        echo (is_file($png) ? 'OK ' : 'FAILED ')."$set-$n\n";
    }
}
