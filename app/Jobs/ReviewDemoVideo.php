<?php

namespace App\Jobs;

use App\Models\DemoVideo;
use App\Services\DemoVideoQualityCheck;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class ReviewDemoVideo implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 75;

    public int $backoff = 30;

    public function __construct(public int $videoId)
    {
        $this->onQueue('demo-video-reviews');
    }

    public function handle(DemoVideoQualityCheck $qualityCheck): void
    {
        $video = DemoVideo::find($this->videoId);
        if ($video?->review_status !== DemoVideo::PENDING) {
            return;
        }

        $disk = Storage::disk('local');
        if (!$disk->exists($video->file_path)) {
            throw new RuntimeException('The demo video file is unavailable.');
        }

        $reason = $qualityCheck->rejectionReason($disk->path($video->file_path));

        $this->finish($reason === null ? DemoVideo::APPROVED : DemoVideo::REJECTED, $reason);
    }

    public function failed(Throwable $exception): void
    {
        $this->finish(DemoVideo::REVIEW_FAILED, 'The review could not finish. Contact support to have the video reviewed again.');
    }

    private function finish(string $status, ?string $message): void
    {
        DemoVideo::whereKey($this->videoId)->where('review_status', DemoVideo::PENDING)->update([
            'review_status' => $status,
            'review_message' => $message,
        ]);
    }
}
