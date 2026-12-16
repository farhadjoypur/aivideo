<?php

// Draws the 1080x1350 pictures of plan.php with headless Edge. Usage: php render.php [slug]
$plan = require __DIR__.'/plan.php';
$edge = 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe';
$out = __DIR__.'/images';
$tmp = sys_get_temp_dir().'/dodo-render';
@mkdir($out);
@mkdir($tmp);
$logo = 'file:///'.str_replace('\\', '/', __DIR__).'/logo.png';
$bn = fn ($n) => strtr((string) $n, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
$e = fn ($s) => htmlspecialchars($s, ENT_QUOTES);

$css = <<<'CSS'
*{box-sizing:border-box;margin:0;padding:0}
html,body{width:1080px;height:1350px;overflow:hidden;background:#fff}
body{font-family:'Nirmala UI',sans-serif;color:#1c2a2f;display:flex;flex-direction:column;padding:64px 72px 0}
.top{display:flex;justify-content:space-between;align-items:center}
.top img{height:104px;border-radius:18px}
.kicker{font-size:30px;font-weight:700;color:#149a7c;background:#e9f6f2;padding:12px 28px;border-radius:40px}
.main{flex:1;display:flex;flex-direction:column;justify-content:center;padding:20px 0 36px}
h1{font-size:80px;line-height:1.22;font-weight:800;letter-spacing:-.5px}
.bar{width:110px;height:10px;border-radius:5px;background:#149a7c;margin:30px 0 24px}
.sub{font-size:38px;line-height:1.4;color:#5a6a70}
.list{margin-top:48px;display:flex;flex-direction:column;gap:20px}
.row{display:flex;align-items:center;gap:30px;background:#f3f7f6;border-radius:26px;padding:24px 30px}
.n{flex:none;width:76px;height:76px;border-radius:50%;background:#149a7c;color:#fff;font-size:40px;font-weight:800;display:flex;align-items:center;justify-content:center}
.row b{display:block;font-size:40px;line-height:1.3}.row small{display:block;font-size:30px;color:#5a6a70}
.prices{margin-top:44px;border:3px solid #e3ecea;border-radius:30px;padding:8px 40px}
.pr{display:flex;justify-content:space-between;align-items:center;padding:20px 0;border-bottom:2px solid #edf2f1}
.pr:last-child{border:0}.pr span{font:600 42px 'Segoe UI',sans-serif}.pr b{font-size:46px;font-weight:800;color:#149a7c}
.note{font-size:28px;color:#7a888d;margin-top:18px}
.chips{margin-top:48px;display:flex;flex-wrap:wrap;gap:18px}
.chips span{background:#e9f6f2;color:#0f7a62;border-radius:60px;padding:16px 34px;font-size:40px;font-weight:700}
.q h1{font-size:96px}
.badge{margin-top:44px;align-self:flex-start;background:#ffb703;color:#1c2a2f;font-size:38px;font-weight:800;padding:18px 36px;border-radius:50px}
.foot{height:128px;margin:0 -72px;padding:0 72px;border-top:2px solid #edf2f1;display:flex;justify-content:space-between;align-items:center}
.foot span{font-size:32px;color:#5a6a70;font-weight:600}.foot b{font:700 44px 'Segoe UI',sans-serif;color:#149a7c}
.many h1{font-size:70px}.many .sub{font-size:34px}.many .bar{margin:24px 0 18px}.many .list{margin-top:36px;gap:14px}
.many .row{padding:16px 28px}.many .n{width:66px;height:66px;font-size:34px}.many .row b{font-size:36px}.many .row small{font-size:27px}
.many .prices{margin-top:32px}.many .pr{padding:11px 0}.many .chips{margin-top:36px;gap:14px}.many .chips span{font-size:33px;padding:12px 26px}
CSS;

foreach ($plan['posts'] as $p) {
    if (isset($argv[1]) && $argv[1] !== $p['slug']) {
        continue;
    }
    $items = $p['items'] ?? [];
    $body = match ($p['kind']) {
        'list' => '<div class="list">'.implode('', array_map(fn ($i, $k) => '<div class="row"><div class="n">'.$bn($k + 1).'</div><div><b>'.$e($i[0]).'</b><small>'.$e($i[1]).'</small></div></div>', $items, array_keys($items))).'</div>',
        'prices' => '<div class="prices">'.implode('', array_map(fn ($i) => '<div class="pr"><span>'.$e($i[0]).'</span><b>'.$e($i[1]).'</b></div>', $items)).'</div><p class="note">'.$e($p['note']).'</p>',
        'chips' => '<div class="chips">'.implode('', array_map(fn ($i) => '<span>'.$e($i).'</span>', $items)).'</div>',
        'question' => '',
    };
    $badge = isset($p['badge']) ? '<div class="badge">'.$e($p['badge']).'</div>' : '';
    $class = trim(($p['kind'] === 'question' ? 'q ' : '').(count($items) + (isset($p['badge']) ? 1 : 0) >= ($p['kind'] === 'chips' ? 9 : 5) ? 'many' : ''));
    $html = '<!doctype html><html><head><meta charset="utf-8"><style>'.$css.'</style></head><body class="'.$class.'">'
        .'<div class="top"><img src="'.$logo.'"><div class="kicker">'.$e($p['kicker']).'</div></div>'
        .'<div class="main"><h1>'.$e($p['head']).'</h1><div class="bar"></div><p class="sub">'.$e($p['sub']).'</p>'.$body.$badge.'</div>'
        .'<div class="foot"><span>ফ্রি বিজ্ঞাপন, সারা বাংলাদেশে</span><b>dodobazar.com</b></div></body></html>';

    $page = "$tmp/{$p['slug']}.html";
    file_put_contents($page, $html);
    $png = "$out/{$p['slug']}.png";
    @unlink($png);
    $proc = proc_open([$edge, '--headless=new', '--disable-extensions', '--hide-scrollbars', '--no-first-run', '--disable-gpu',
        '--allow-file-access-from-files', '--force-device-scale-factor=1', '--user-data-dir='.str_replace('/', '\\', "$tmp/profile"),
        '--window-size=1080,1350', '--screenshot='.str_replace('/', '\\', $png), 'file:///'.str_replace('\\', '/', $page)], [1 => ['file', 'NUL', 'w'], 2 => ['file', 'NUL', 'w']], $pipes);
    proc_close($proc);
    echo (is_file($png) ? 'OK ' : 'FAILED ').$p['slug']."\n";
}
