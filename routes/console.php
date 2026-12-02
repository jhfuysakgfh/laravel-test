<?php

use App\Jobs\ReviewDemoVideo;
use App\Models\DemoVideo;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('demo-videos:review {id}', function () {
    $video = DemoVideo::find($this->argument('id'));
    if (!$video || !in_array($video->review_status, [DemoVideo::PENDING, DemoVideo::REVIEW_FAILED], true)) {
        $this->error('Choose a demo video with a pending or unavailable review.');

        return 1;
    }

    $video->forceFill(['review_status' => DemoVideo::PENDING, 'review_message' => null])->save();
    ReviewDemoVideo::dispatch($video->id);
    $this->info('Demo video queued for review.');

    return 0;
})->purpose('Queue an existing demo video for a quality review');
