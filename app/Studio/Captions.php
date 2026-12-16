<?php

namespace App\Studio;

/** Builds an ASS subtitle file. libass shapes Bengali conjuncts correctly; drawn text would not. */
class Captions
{
    private const PHRASE = 34;

    public function build(string $heading, string $narration, float $seconds, int $width, int $height): string
    {
        $font = config('autocaster.studio.font');
        $portrait = $height > $width;
        [$big, $small, $side] = $portrait ? [92, 66, 80] : [84, 56, 160];
        $top = (int) ($height * ($portrait ? 0.13 : 0.1));
        $bottom = (int) ($height * ($portrait ? 0.22 : 0.1));

        $lines = [
            '[Script Info]', 'ScriptType: v4.00+', "PlayResX: $width", "PlayResY: $height", 'WrapStyle: 0', 'ScaledBorderAndShadow: yes', '',
            '[V4+ Styles]',
            'Format: Name, Fontname, Fontsize, PrimaryColour, OutlineColour, BackColour, Bold, BorderStyle, Outline, Shadow, Alignment, MarginL, MarginR, MarginV, Encoding',
            "Style: Head,$font,$big,&H00FFFFFF,&H00202A17,&H80000000,-1,1,5,2,8,$side,$side,$top,1",
            "Style: Cap,$font,$small,&H00FFFFFF,&H00202A17,&H80000000,-1,1,4,1,2,$side,$side,$bottom,1", '',
            '[Events]', 'Format: Layer, Start, End, Style, Text',
        ];
        if ($heading !== '') {
            $lines[] = 'Dialogue: 0,'.$this->time(0).','.$this->time($seconds).',Head,{\fad(250,0)}'.$this->clean($heading);
        }
        $phrases = $this->phrases($narration);
        $total = max(1, array_sum(array_map('mb_strlen', $phrases)));
        $at = 0.0;
        foreach ($phrases as $phrase) {
            // Speech time is close to proportional to text length.
            $end = $at + $seconds * mb_strlen($phrase) / $total;
            $lines[] = 'Dialogue: 0,'.$this->time($at).','.$this->time($end).',Cap,'.$this->clean($phrase);
            $at = $end;
        }

        return implode("\n", $lines)."\n";
    }

    /** @return list<string> */
    public function phrases(string $text): array
    {
        $phrases = [];
        $line = '';
        foreach (preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) as $word) {
            if ($line !== '' && mb_strlen("$line $word") > self::PHRASE) {
                $phrases[] = $line;
                $line = '';
            }
            $line = ltrim("$line $word");
            if (preg_match('/[।.!?]$/u', $word)) {
                $phrases[] = $line;
                $line = '';
            }
        }

        return $line === '' ? $phrases : [...$phrases, $line];
    }

    private function clean(string $text): string
    {
        return trim(preg_replace('/\s+/u', ' ', strtr($text, ['{' => '(', '}' => ')', '\\' => '/'])));
    }

    private function time(float $seconds): string
    {
        $cs = (int) round($seconds * 100);

        return sprintf('%d:%02d:%02d.%02d', intdiv($cs, 360000), intdiv($cs, 6000) % 60, intdiv($cs, 100) % 60, $cs % 100);
    }
}
