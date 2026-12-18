<?php

// Thumbnails for every DoDoBazar short (1080x1920 JPG, used as YouTube thumbnail and Reel cover).
// One hook in two lines, one word lit up in yellow, a big real ad photo, one round sticker. Nothing else.
// Usage: php covers.php [live video id]   Output: covers/video-<id>.jpg
$img = fn ($name) => __DIR__.'/videos2/img/image_'.$name.'.webp';
$c = [
    // id => [line 1, line 2 (yellow), photos, sticker, sticker style, background]
    1 => ['না দেখে', 'টাকা দেবেন না!', ['6b1d1cf53854d'], 'সাবধান!', 'red', '#b3122e'],
    2 => ['বিক্রি করুন', 'একদম ফ্রিতে', ['6b122af78bb2b'], '৳০', 'yellow', '#0b8a5f'],
    3 => ['যা খুঁজছেন,', 'সব এক জায়গায়', ['6930d9a433e31', '6b1df8940d7ba', '6b1d7059bcd99'], '', '', '#5b21d6'],
    4 => ['ঘরের পুরনো জিনিস', 'মানেই টাকা!', ['6b18b0d0c9d4b', '6b0b018d3149e', '6b1b04ec258ed'], '', '', '#c2410c'],
    5 => ['পুরনো আইফোন', 'দাম কত?', ['6b1cb2890ff63'], '৳ ??', 'yellow', '#1e3a8a'],
    6 => ['ফোন কেনার আগে', 'এই ৫টা দেখুন', ['6b1d7059bcd99'], '৫', 'yellow', '#0f766e'],
    7 => ['১০ হাজারের নিচে', 'ভালো ফোন', ['6b12d3e1ad3fa'], '৫টা ফোন', 'yellow', '#be123c'],
    8 => ['বিজ্ঞাপন দিলেন,', 'কল আসে না?', ['6b1cb2894c1c8'], 'কেন?', 'red', '#312e81'],
    9 => ['ঘরে পড়ে আছে', 'হাজার টাকা!', ['6b1cb28938f3d'], '৳', 'yellow', '#9a3412'],
    10 => ['ফ্ল্যাট বিক্রি', 'দালাল ছাড়াই', ['6b1115f99948e'], 'কমিশন ৳০', 'yellow', '#155e75'],
    11 => ['গাড়ি বিক্রি', 'কমিশন ছাড়াই', ['6972d4d1814ae'], 'কমিশন ৳০', 'yellow', '#1d4ed8'],
    12 => ['নতুন হোক বা পুরাতন', 'সব কিনুন, সব বেচুন', ['6b1c5c70e9567', '6b18eb1b9537b', '6b1e5e1b8de42'], '', '', '#047857'],
    13 => ['দাম আন্দাজ করুন!', 'কয়টা মিলবে?', ['6b1d1cf53854d'], '৳ ???', 'yellow', '#6d28d9'],
    14 => ['শীতের পোশাক', 'মাত্র ৳৬০০ থেকে', ['6b1a9d171b2d9'], '৳৬০০', 'yellow', '#0e5a8a'],
    15 => ['কত টাকায়', 'কোন গাড়ি?', ['6930d9a433e31'], '২১ লাখ থেকে ৮০ লাখ', 'yellow', '#1e40af'],
    16 => ['বাইক কেনার আগে', 'এই ৪টা দেখুন', ['6b1c5c70e9567'], '৪', 'yellow', '#c2410c'],
    17 => ['১০০০ টাকার নিচে', 'কী কী পাবেন?', ['6b1df8940d7ba', '6b18eb1b9537b', '6b1265a9779ae'], '', '', '#be185d'],
    18 => ['ফ্ল্যাট কেনার আগে', 'এই ৫টা কাগজ', ['6b1233e6b3f55'], '৫', 'yellow', '#a16207'],
    19 => ['৩০ হাজারের নিচে', 'ল্যাপটপ?', ['6b1e5e1b8de42'], '৳২৫,০০০', 'yellow', '#0e7490'],
    20 => ['নতুন কিনবেন', 'না পুরাতন?', ['6b1de7d5a640d', '6b1cb2890ff63'], 'VS', 'vs', '#3f3f46'],
    21 => ['ফাঁকা ঘর?', 'কম খরচে সাজান', ['6b1d8f2f36bf8'], '', '', '#92400e'],
    22 => ['একটা পুরনো ফোনের', 'গল্প', ['6b1f5fcb40de8'], '❤', 'red', '#9f1239'],
];

$edge = 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe';
$out = __DIR__.'/covers';
$tmp = sys_get_temp_dir().'/dodo-covers';
@mkdir($out);
@mkdir($tmp);
$url = fn ($f) => 'file:///'.str_replace('\\', '/', $f);
$e = fn ($s) => htmlspecialchars($s, ENT_QUOTES);

foreach ($c as $id => [$l1, $l2, $photos, $sticker, $style, $bg]) {
    if (isset($argv[1]) && (int) $argv[1] !== $id) {
        continue;
    }
    $n = count($photos);
    $pics = '';
    foreach ($photos as $i => $p) {
        $pics .= '<div class="ph ph'.$n.'-'.$i.'" style="background-image:url(\''.$url($img($p)).'\')"></div>';
    }
    $stick = $sticker === '' ? '' : '<div class="st '.$style.(mb_strlen($sticker) > 6 ? ' long' : '').'" style="--fs:'.(mb_strlen($sticker) <= 2 ? 120 : (mb_strlen($sticker) <= 6 ? 66 : 52)).'px">'.$e($sticker).'</div>';
        $html = '<!doctype html><html><head><meta charset="utf-8"><style>
*{box-sizing:border-box;margin:0}
html,body{width:1080px;height:1920px;overflow:hidden}
body{font-family:"Nirmala UI",sans-serif;color:#fff;position:relative;
 background:radial-gradient(circle at 50% 62%,rgba(255,255,255,.28),rgba(255,255,255,0) 46%),
 linear-gradient(180deg,'.$bg.' 0%,color-mix(in srgb,'.$bg.' 62%,#000) 100%)}
.logo{position:absolute;top:96px;left:50%;transform:translateX(-50%);background:#fff;border-radius:40px;padding:14px 34px;display:flex;box-shadow:0 10px 30px rgba(0,0,0,.25)}
.logo img{height:100px}
.hook{position:absolute;top:250px;left:40px;right:40px;text-align:center}
.l1{display:inline-block;white-space:nowrap;font-size:118px;font-weight:700;line-height:1.15;text-shadow:0 6px 0 rgba(0,0,0,.28),0 14px 34px rgba(0,0,0,.35);-webkit-text-stroke:3px #fff}
.l2{white-space:nowrap;display:inline-block;margin-top:22px;background:#ffd60a;color:#14181f;font-size:124px;font-weight:700;line-height:1.12;padding:8px 40px 20px;border-radius:26px;transform:rotate(-2deg);box-shadow:0 14px 0 rgba(0,0,0,.22);-webkit-text-stroke:3px #14181f}
.ph{position:absolute;background:#fff center/cover no-repeat;border:14px solid #fff;border-radius:46px;box-shadow:0 34px 80px rgba(0,0,0,.45)}
.ph1-0{left:100px;top:740px;width:880px;height:1000px;transform:rotate(-3deg)}
.ph2-0{left:40px;top:780px;width:520px;height:820px;transform:rotate(-5deg)}
.ph2-1{right:40px;top:860px;width:520px;height:820px;transform:rotate(5deg)}
.ph3-0{left:30px;top:780px;width:500px;height:600px;transform:rotate(-7deg)}
.ph3-1{right:30px;top:780px;width:500px;height:600px;transform:rotate(6deg)}
.ph3-2{left:250px;top:1120px;width:580px;height:620px;transform:rotate(-1deg);z-index:2}
.st{position:absolute;z-index:3;right:70px;top:700px;width:250px;height:250px;border-radius:50%;display:flex;align-items:center;justify-content:center;text-align:center;
 font-size:var(--fs);white-space:nowrap;font-weight:700;line-height:1.05;padding:20px;transform:rotate(10deg);box-shadow:0 18px 40px rgba(0,0,0,.4);border:10px solid #fff}
.st.long{white-space:normal;width:300px;height:300px}
.yellow{background:#ffd60a;color:#14181f}
.red{background:#e11d48;color:#fff}
.vs{background:#14181f;color:#ffd60a;right:auto;left:50%;top:1080px;margin-left:-125px;transform:none;font-family:"Segoe UI",sans-serif;font-weight:900}
.url{position:absolute;bottom:80px;left:0;right:0;text-align:center;font:600 44px "Segoe UI",sans-serif;color:rgba(255,255,255,.85);letter-spacing:1px}
</style></head><body>
<div class="logo"><img src="'.$url(__DIR__.'/logo.png').'"></div>
<div class="hook"><div class="l1">'.$e($l1).'</div><br><div class="l2">'.$e($l2).'</div></div>
'.$pics.$stick.'
<div class="url">dodobazar.com</div><script>for(const el of document.querySelectorAll(".l1,.l2")){let s=parseFloat(getComputedStyle(el).fontSize);while(el.offsetWidth>990&&s>40){s-=2;el.style.fontSize=s+"px"}}</script>
</body></html>';
    $page = "$tmp/cover-$id.html";
    file_put_contents($page, $html);
    $png = "$tmp/cover-$id.png";
    @unlink($png);
    $proc = proc_open([$edge, '--headless=new', '--disable-extensions', '--hide-scrollbars', '--no-first-run', '--disable-gpu',
        '--allow-file-access-from-files', '--force-device-scale-factor=1', '--virtual-time-budget=3000', '--user-data-dir='.str_replace('/', '\\', "$tmp/profile"),
        '--window-size=1080,1920', '--screenshot='.str_replace('/', '\\', $png), $url($page)], [1 => ['file', 'NUL', 'w'], 2 => ['file', 'NUL', 'w']], $pipes);
    proc_close($proc);
    $jpg = "$out/video-$id.jpg";
    @unlink($jpg);
    if (is_file($png)) {
        exec('ffmpeg -loglevel error -y -i '.escapeshellarg($png).' -q:v 3 '.escapeshellarg($jpg));
    }
    echo (is_file($jpg) ? 'OK ' : 'FAILED ')."video-$id\n";
}
