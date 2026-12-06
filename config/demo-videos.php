<?php

return [
    'max_upload_bytes' => 1_000_000_000,
    'upload_chunk_bytes' => 8 * 1024 * 1024,
    'automatic_review_target_minutes' => 5,
    'automatic_review_fee_threshold' => 500,
    'ffmpeg' => env('FFMPEG_BINARY', 'ffmpeg'),
    'ffprobe' => env('FFPROBE_BINARY', 'ffprobe'),
];
