<?php

namespace App\Studio;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Asks Claude for a scene-by-scene script as JSON. */
class ScriptWriter
{
    public function write(string $topic, string $language, int $seconds, ?string $notes): array
    {
        $key = config('autocaster.studio.anthropic_key');
        if (! $key) {
            throw new RuntimeException('.env ফাইলে ANTHROPIC_API_KEY দিন, অথবা নিজের স্ক্রিপ্ট লিখুন।');
        }
        $languageName = $language === 'bn' ? 'Bengali as spoken in Bangladesh' : 'English';
        $text = ['type' => 'string'];

        $response = Http::withHeaders([
            'x-api-key' => $key,
            'anthropic-version' => '2026-10-21',
            'anthropic-beta' => 'server-side-fallback-2026-07-01',
        ])->timeout(300)->post('https://api.anthropic.com/v1/messages', [
            'model' => config('autocaster.studio.anthropic_model'),
            'max_tokens' => 16000,
            // If a safety check declines by mistake, the API retries on another model itself.
            'fallbacks' => 'default',
            'output_config' => [
                'effort' => 'medium',
                'format' => ['type' => 'json_schema', 'schema' => [
                    'type' => 'object',
                    'additionalProperties' => false,
                    'required' => ['title', 'description', 'tags', 'scenes'],
                    'properties' => [
                        'title' => $text,
                        'description' => $text,
                        'tags' => ['type' => 'array', 'items' => $text],
                        'scenes' => ['type' => 'array', 'items' => [
                            'type' => 'object',
                            'additionalProperties' => false,
                            'required' => ['heading', 'narration'],
                            'properties' => ['heading' => $text, 'narration' => $text],
                        ]],
                    ],
                ]],
            ],
            'system' => <<<TXT
            You write scripts for short narrated videos on YouTube and Facebook. Write everything in $languageName.

            The narration is read aloud by a text-to-speech voice, so write the way a person speaks: short sentences, numbers and abbreviations spelled out as words, no emoji, no stage directions. Open with the most interesting concrete point, not a greeting. State only facts you are confident are true; where you are not, leave the claim out.

            - title: under 90 characters, says what the viewer will learn, no < or >.
            - description: two or three sentences, under 1200 characters, no < or >.
            - tags: 5 to 8 short search terms without #.
            - scenes: each has a heading of at most 5 words shown on screen, and narration of 1 to 3 sentences.
            TXT,
            'messages' => [[
                'role' => 'user',
                'content' => "Topic: $topic\nSpoken length: about $seconds seconds in total, at roughly 2 words per second.".($notes ? "\nNotes from the channel owner: $notes" : ''),
            ]],
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('Claude: '.($response->json('error.message') ?? 'HTTP '.$response->status()));
        }
        if ($response->json('stop_reason') === 'refusal') {
            throw new RuntimeException('Claude এই বিষয়ে স্ক্রিপ্ট লিখতে রাজি হয়নি। বিষয়টি অন্যভাবে লিখুন।');
        }
        $json = collect($response->json('content'))->where('type', 'text')->pluck('text')->implode('');
        $script = json_decode($json, true);
        if ($response->json('stop_reason') !== 'end_turn' || empty($script['scenes'])) {
            throw new RuntimeException('Claude-এর উত্তর অসম্পূর্ণ এসেছে। আবার চেষ্টা করুন।');
        }

        return $script;
    }
}
