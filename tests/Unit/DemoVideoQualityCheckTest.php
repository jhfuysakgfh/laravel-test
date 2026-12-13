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
            'format' => ['duration' => 1200],
            'streams' => [
                ['index' => 0, 'codec_type' => 'video', 'codec_name' => 'h264', 'width' => 478, 'height' => 850, 'duration' => 1200],
                ['index' => 1, 'codec_type' => 'audio', 'codec_name' => 'aac', 'duration' => 1200],
            ],
        ], JSON_THROW_ON_ERROR);

        foreach ([
            ["mean_volume: -18.0 dB\nNoise floor dB: -52.0", null],
            ["mean_volume: -18.0 dB\nNoise floor dB: -inf", null],
            ["mean_volume: -18.0 dB\nNoise floor dB: -45.0", null],
            ["mean_volume: -18.0 dB\nNoise floor dB: -32.0", 'background audio level'],
            ["mean_volume: -18.0 dB\nsilence_duration: 1020", 'mostly silent'],
            ["mean_volume: -18.0 dB\nblack_duration:1080", 'most of the recording is black'],
        ] as [$log, $expected]) {
            Process::fake([
                '*review_demo.py*' => Process::result(output: '{"picture":30,"speech":4}'),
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

    public function test_poor_speech_requires_manual_review_even_with_a_clear_picture(): void
    {
        Process::fake([
            '*review_demo.py*' => Process::result(output: '{"picture":22,"speech":2.1}'),
            '*ffprobe*' => Process::result(output: json_encode([
                'format' => ['duration' => 60],
                'streams' => [
                    ['index' => 0, 'codec_type' => 'video', 'codec_name' => 'h264', 'width' => 640, 'height' => 480, 'duration' => 60],
                    ['index' => 1, 'codec_type' => 'audio', 'codec_name' => 'aac', 'duration' => 60],
                ],
            ])),
            '*ffmpeg*' => Process::result(errorOutput: "mean_volume: -18.0 dB\nNoise floor dB: -52.0"),
        ]);
        $this->expectException(\App\Services\ManualDemoReview::class);
        $this->expectExceptionMessage('speech quality');
        (new DemoVideoQualityCheck)->rejectionReason('demo.mp4');
    }

    public function test_video_length_does_not_block_the_automatic_quality_review(): void
    {
        $checker = new DemoVideoQualityCheck;

        foreach ([15, 60, 1800, 1801] as $duration) {
            $metadata = json_encode([
                'format' => ['duration' => $duration],
                'streams' => [
                    ['index' => 0, 'codec_type' => 'video', 'codec_name' => 'h264', 'width' => 640, 'height' => 480, 'duration' => $duration],
                    ['index' => 1, 'codec_type' => 'audio', 'codec_name' => 'aac', 'duration' => $duration],
                ],
            ], JSON_THROW_ON_ERROR);
            Process::fake([
                '*review_demo.py*' => Process::result(output: '{"picture":30,"speech":4}'),
                '*ffprobe*' => Process::result(output: $metadata),
                '*ffmpeg*' => Process::result(errorOutput: "mean_volume: -18.0 dB\nNoise floor dB: -52.0"),
            ]);

            $this->assertNull($checker->rejectionReason('demo.mp4'));
        }
    }
}
