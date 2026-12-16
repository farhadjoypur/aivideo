<?php
/*
 * Voice-over for the shorts (for later, when the ElevenLabs account works again).
 *   php voice.php            make voice/v<video>-<line>.mp3 for every line that has no file yet
 *   php voice.php 3 7        only videos 3 and 7
 *   php voice.php --dry-run  only list the lines and count the characters
 * The lines and their start times are in videos-a.js / videos-b.js (voice: [[seconds, 'text'], ...]).
 * Afterwards: php make.php <videos>  (the music steps back while the voice speaks), then publish again.
 */
$dir = __DIR__;
$dry = in_array('--dry-run', $argv, true);
$only = array_values(array_filter(array_map('intval', array_slice($argv, 1))));
$env = [];
foreach (file(dirname($dir, 3).'/.env', FILE_IGNORE_NEW_LINES) as $line) {
    if (preg_match('/^([A-Z_]+)=(.*)$/', $line, $m)) { $env[$m[1]] = trim($m[2], " \"'"); }
}
$lines = [];
foreach (['videos-a.js', 'videos-b.js'] as $f) {
    $src = file_get_contents("$dir/$f");
    preg_match_all('/K\.video\((\d+),.*?voice: \[(.*?)\]\],/s', $src, $mm, PREG_SET_ORDER);
    foreach ($mm as $m) {
        preg_match_all("/\[([\d.]+), '([^']+)'/u", $m[2] . ']', $ls, PREG_SET_ORDER);
        $lines[(int) $m[1]] = array_map(fn ($l) => $l[2], $ls);
    }
}
ksort($lines);
@mkdir("$dir/voice");
$total = 0;
foreach ($lines as $v => $texts) {
    if ($only && ! in_array($v, $only, true)) continue;
    foreach ($texts as $i => $text) {
        $file = "$dir/voice/v$v-" . ($i + 1) . '.mp3';
        if (is_file($file)) continue;
        $total += mb_strlen($text);
        if ($dry) { echo "v$v-" . ($i + 1) . ": $text\n"; continue; }
        $ch = curl_init('https://api.elevenlabs.io/v1/text-to-speech/' . $env['ELEVENLABS_VOICE_ID'] . '?output_format=mp3_44100_128');
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 120,
            CURLOPT_HTTPHEADER => ['xi-api-key: ' . $env['ELEVENLABS_API_KEY'], 'Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode(['text' => $text, 'model_id' => $env['ELEVENLABS_MODEL'] ?? 'eleven_v3', 'voice_settings' => ['speed' => 1.1]], JSON_UNESCAPED_UNICODE)]);
        $mp3 = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($code !== 200) { exit("ElevenLabs HTTP $code: " . substr((string) $mp3, 0, 300) . "\n"); }
        file_put_contents($file, $mp3);
        echo "v$v-" . ($i + 1) . ".mp3  " . round(strlen($mp3) * 8 / 128000, 1) . " s\n";
    }
}
echo "$total characters\n";
