<?php

namespace App\Jobs;

use App\Models\DemoVideo;
use App\Services\DemoVideoHlsEncoder;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class EncodeDemoVideoStream implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 1850;

    public int $backoff = 60;

    public function __construct(public int $videoId)
    {
        $this->onConnection('demo-video-streaming')->onQueue('demo-video-streams');
    }

    public function handle(DemoVideoHlsEncoder $encoder): void
    {
        $video = DemoVideo::notRejected()->find($this->videoId);
        if ($video === null || $video->hls_directory !== null) {
            return;
        }

        $disk = Storage::disk('local');
        $directory = 'demo-video-streams/'.$video->id.'/'.Str::uuid();
        if (!$disk->exists($video->file_path) || !$disk->makeDirectory($directory)) {
            throw new RuntimeException('Demo video or its streaming storage is unavailable.');
        }

        $published = false;
        try {
            $encoder->encode($disk->path($video->file_path), $disk->path($directory));
            $published = DemoVideo::notRejected()->whereKey($video->id)->where('file_path', $video->file_path)->whereNull('hls_directory')
                ->update(['hls_directory' => $directory]) === 1;
        } finally {
            if (!$published) {
                $disk->deleteDirectory($directory);
            }
        }
    }
}
