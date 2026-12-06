<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;

class ExpireDemoVideoUpload implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $teacherId, public string $uploadId)
    {
        $this->onConnection('database')->onQueue('default');
    }

    public function handle(): void
    {
        Storage::disk('local')->deleteDirectory("demo-upload-parts/{$this->teacherId}/{$this->uploadId}");
    }
}
