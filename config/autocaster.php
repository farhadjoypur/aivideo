<?php

return [
    'setup_key' => env('SETUP_KEY'),
    'publish_seconds' => (int) env('PUBLISH_SECONDS', 50),
    'graph_version' => env('FACEBOOK_GRAPH_VERSION', 'v27.0'),
    'max_attempts' => 5,
    // ভিডিও এত মিনিট আগে আপলোড শুরু হয়, যাতে ঠিক সময়ে প্রকাশ পায়
    'early_minutes' => 30,
    'followup_attempts' => 10,
    // নির্ধারিত সময় থেকে এত ঘণ্টা পার হলে আর দেরিতে পোস্ট হবে না
    'missed_after_hours' => 24,

    'studio' => [
        'enabled' => (bool) env('STUDIO_ENABLED', false),
        'anthropic_key' => env('ANTHROPIC_API_KEY'),
        'anthropic_model' => env('ANTHROPIC_MODEL', 'claude-opus-5-5'),
        'elevenlabs_key' => env('ELEVENLABS_API_KEY'),
        'elevenlabs_voice' => env('ELEVENLABS_VOICE_ID'),
        'elevenlabs_model' => env('ELEVENLABS_MODEL', 'eleven_v3'),
        'ffmpeg' => env('FFMPEG_PATH', 'ffmpeg'),
        'font' => env('STUDIO_FONT', 'Nirmala UI'),
        'server_url' => rtrim((string) env('STUDIO_SERVER_URL', ''), '/'),
        'server_token' => env('STUDIO_SERVER_TOKEN'),
    ],
];
