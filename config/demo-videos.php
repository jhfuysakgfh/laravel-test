<?php

return [
    'max_upload_bytes' => 1_000_000_000,
    'upload_chunk_bytes' => 8 * 1024 * 1024,
    'automatic_review_target_minutes' => 5,
    'ai_review' => env('DEMO_AI_REVIEW', true),
    'python' => env('DEMO_PYTHON', 'python'),
    'max_brisque' => 55,
    'min_dnsmos' => 3.0,
    'ffmpeg' => env('FFMPEG_BINARY', 'ffmpeg'),
    'ffprobe' => env('FFPROBE_BINARY', 'ffprobe'),
];
