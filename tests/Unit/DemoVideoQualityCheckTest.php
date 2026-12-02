<?php

namespace Tests\Unit;

use App\Services\DemoVideoQualityCheck;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class DemoVideoQualityCheckTest extends TestCase
{
    public function test_quality_check_distinguishes_playable_quiet_and_black_videos(): void
    {
        $metadata = json_encode([
            'format' => ['duration' => 10],
            'streams' => [
                ['index' => 0, 'codec_type' => 'video', 'codec_name' => 'h264', 'width' => 478, 'height' => 850, 'duration' => 10],
                ['index' => 1, 'codec_type' => 'audio', 'codec_name' => 'aac', 'duration' => 10],
            ],
        ], JSON_THROW_ON_ERROR);

        foreach ([
            ["mean_volume: -18.0 dB\nNoise floor dB: -52.0", null],
            ["mean_volume: -18.0 dB\nNoise floor dB: -inf", null],
            ["mean_volume: -18.0 dB\nNoise floor dB: -45.0", null],
            ["mean_volume: -18.0 dB\nNoise floor dB: -32.0", 'background audio level'],
            ["mean_volume: -18.0 dB\nsilence_duration: 8.5", 'mostly silent'],
            ["mean_volume: -18.0 dB\nblack_duration:9", 'most of the recording is black'],
        ] as [$log, $expected]) {
            Process::fake([
                '*ffprobe*' => Process::result(output: $metadata),
                '*ffmpeg*' => Process::result(errorOutput: $log),
            ]);

            $reason = (new DemoVideoQualityCheck)->rejectionReason('demo.mp4');

            if ($expected === null) {
                $this->assertNull($reason);
            } else {
                $this->assertStringContainsString($expected, strtolower($reason));
            }
        }
    }
}
