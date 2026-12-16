<?php

namespace App\Studio;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class VoiceMaker
{
    /** Returns the MP3 path. Unchanged text reuses the old file, so a re-render costs no credits. */
    public function make(string $text, string $language, string $dir): string
    {
        $config = config('autocaster.studio');
        $path = $dir.'/voice-'.substr(sha1($text.$config['elevenlabs_voice'].$config['elevenlabs_model'].$language), 0, 16).'.mp3';
        if (is_file($path)) {
            return $path;
        }
        if (! $config['elevenlabs_key'] || ! $config['elevenlabs_voice']) {
            throw new RuntimeException('.env ফাইলে ELEVENLABS_API_KEY ও ELEVENLABS_VOICE_ID দিন।');
        }

        $response = Http::withHeaders(['xi-api-key' => $config['elevenlabs_key']])->timeout(180)
            ->post('https://api.elevenlabs.io/v1/text-to-speech/'.rawurlencode($config['elevenlabs_voice']).'?output_format=mp3_44100_128', [
                'text' => $text,
                'model_id' => $config['elevenlabs_model'],
                'language_code' => $language,
            ]);
        if (! $response->successful()) {
            $detail = $response->json('detail.message') ?? $response->json('detail.0.msg') ?? 'HTTP '.$response->status();
            throw new RuntimeException("ElevenLabs: $detail");
        }
        file_put_contents($path, $response->body());

        return $path;
    }
}
