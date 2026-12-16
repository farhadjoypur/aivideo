<?php
// Downloads the ad photos the videos use (from dodobazar.com) into img/.
$sets = require __DIR__ . '/../sliders.php';
$files = ['image_696edd9aab454.webp', 'image_69704504ab2c0.webp', 'image_69704e737993c.webp', 'image_6972d4d1814ae.webp', 'image_6930d9a433e31.webp', 'image_6959be75e47ac.webp'];
foreach ($sets as $s) foreach ($s['ads'] as $a) $files[] = $a[4];
foreach (array_unique($files) as $f) {
    $to = __DIR__ . '/img/' . $f;
    if (is_file($to) && filesize($to) > 0) continue;
    $b = @file_get_contents('https://www.dodobazar.com/assets/img/adPost/' . $f);
    echo $f, ' ', $b ? strlen($b) : 'FAILED', "\n";
    if ($b) file_put_contents($to, $b);
}
