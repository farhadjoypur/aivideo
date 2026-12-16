<?php

namespace App\Studio;

use Illuminate\Support\Facades\Process;
use RuntimeException;
use Throwable;

/** Runs FFmpeg inside the project folder, so no Windows path has to be escaped in a filter. */
class Renderer
{
    private const FPS = 30;

    private const COLOURS = [['0x0c3b2e', '0x1f7a5c'], ['0x1c2440', '0x3f5b94'], ['0x43202b', '0x96485a'], ['0x3a2c12', '0x94702b']];

    public function __construct(private Captions $captions) {}

    public function available(): bool
    {
        try {
            return Process::timeout(10)->run([config('autocaster.studio.ffmpeg'), '-version'])->successful();
        } catch (Throwable) {
            return false;
        }
    }

    /** Frame size for a format. */
    public static function size(string $format): array
    {
        return $format === 'landscape' ? [1920, 1080] : [1080, 1920];
    }

    public function scene(string $dir, int $index, array $scene, string $voice, string $format): void
    {
        [$w, $h] = self::size($format);
        // A short pause after each scene keeps the narration from running together.
        $seconds = $this->duration($voice) + 0.35;
        $frames = (int) ceil($seconds * self::FPS);
        file_put_contents("$dir/scene-$index.ass", $this->captions->build($scene['heading'] ?? '', $scene['narration'], $seconds - 0.35, $w, $h));

        $image = $scene['image'] ?? null;
        if ($image && is_file("$dir/$image")) {
            $input = ['-i', $image];
            [$bigW, $bigH] = [$w * 2, $h * 2];
            // Zooming on a doubled frame avoids visible jitter; the dark layer keeps text readable.
            $picture = "scale=$bigW:$bigH:force_original_aspect_ratio=increase,crop=$bigW:$bigH,"
                ."zoompan=z='1+0.08*on/$frames':x='iw/2-iw/zoom/2':y='ih/2-ih/zoom/2':d=$frames:s={$w}x$h:fps=".self::FPS
                .',drawbox=c=black@0.28:t=fill';
        } else {
            [$a, $b] = self::COLOURS[$index % count(self::COLOURS)];
            $input = ['-f', 'lavfi', '-i', "gradients=s={$w}x$h:c0=$a:c1=$b:speed=0.012:r=".self::FPS];
            $picture = 'null';
        }

        $this->run($dir, [
            ...$input, '-i', basename($voice),
            '-filter_complex', "[0:v]$picture,ass=scene-$index.ass,setsar=1,format=yuv420p[v];[1:a]aresample=48000,apad[a]",
            '-map', '[v]', '-map', '[a]', '-t', sprintf('%.3F', $seconds),
            '-r', (string) self::FPS, '-c:v', 'libx264', '-preset', 'veryfast', '-crf', '20', '-g', '60',
            '-c:a', 'aac', '-b:a', '160k', '-ar', '48000', '-ac', '2',
            "scene-$index.mp4",
        ]);
    }

    /** Joins the scenes; returns the length in seconds. */
    public function join(string $dir, int $count, string $output): float
    {
        $list = '';
        for ($i = 0; $i < $count; $i++) {
            if (! is_file("$dir/scene-$i.mp4")) {
                throw new RuntimeException('দৃশ্য '.($i + 1).' এখনো তৈরি হয়নি।');
            }
            $list .= "file 'scene-$i.mp4'\n";
        }
        file_put_contents("$dir/list.txt", $list);
        $this->run($dir, ['-f', 'concat', '-safe', '0', '-i', 'list.txt', '-c', 'copy', '-movflags', '+faststart', $output]);

        return $this->duration("$dir/$output");
    }

    public function duration(string $file): float
    {
        // Without an output FFmpeg exits with an error, but prints the length first.
        $text = Process::path(dirname($file))->timeout(30)
            ->run([config('autocaster.studio.ffmpeg'), '-hide_banner', '-i', basename($file)])->errorOutput();
        if (! preg_match('/Duration: (\d+):(\d+):([\d.]+)/', $text, $m)) {
            throw new RuntimeException('ফাইলের দৈর্ঘ্য পড়া যায়নি: '.basename($file));
        }

        return $m[1] * 3600 + $m[2] * 60 + (float) $m[3];
    }

    private function run(string $dir, array $arguments): void
    {
        $result = Process::path($dir)->timeout(900)
            ->run([config('autocaster.studio.ffmpeg'), '-hide_banner', '-loglevel', 'error', '-y', ...$arguments]);
        if (! $result->successful()) {
            throw new RuntimeException('FFmpeg: '.mb_substr(trim($result->errorOutput()) ?: 'চালু করা যায়নি', -400));
        }
    }
}
