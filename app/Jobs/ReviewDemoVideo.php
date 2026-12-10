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

    public int $tries = 1;

    public int $timeout = 270;

    public bool $failOnTimeout = true;

    public ?string $filePath = null;

    public function __construct(public int $videoId, ?string $filePath = null)
    {
        $this->filePath = $filePath;
        $this->onQueue('demo-video-reviews');
    }

    public function handle(DemoVideoQualityCheck $qualityCheck): void
    {
        $video = DemoVideo::find($this->videoId);
        if ($video?->review_status !== DemoVideo::PENDING || ($this->filePath !== null && $video->file_path !== $this->filePath)) {
            return;
        }
        $this->filePath = $video->file_path;
        if (!$video->qualifiesForAutomaticReview()) {
            $this->finish(DemoVideo::MANUAL_REVIEW, null);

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
        $this->finish(DemoVideo::REVIEW_FAILED, 'The automatic review could not finish. An admin can review this video manually.');
    }

    private function finish(string $status, ?string $message): void
    {
        DemoVideo::whereKey($this->videoId)->where('review_status', DemoVideo::PENDING)
            ->when($this->filePath !== null, fn ($query) => $query->where('file_path', $this->filePath))
            ->update([
                'review_status' => $status,
                'review_message' => $message,
            ]);
    }
}
