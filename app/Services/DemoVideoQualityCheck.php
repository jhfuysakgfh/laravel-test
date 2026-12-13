<?php

namespace App\Services;

use Illuminate\Support\Facades\Process;
use RuntimeException;

class DemoVideoQualityCheck
{
    private const MAX_NOISE_FLOOR_DBFS = -45;

    private const UNREADABLE_VIDEO = 'The MP4 could not be read. Export it again and upload a new copy.';

    private function probe(string $path): ?array
    {
        $probe = Process::path(dirname($path))->timeout(10)->run([
            config('demo-videos.ffprobe'), '-v', 'error', '-protocol_whitelist', 'file',
            '-f', 'mov', '-enable_drefs', '0', '-show_streams', '-show_format', '-of', 'json', $path,
        ]);

        if ($probe->failed()) {
            if ($probe->exitCode() !== 1) {
                throw new RuntimeException('The video probe could not run.');
            }

            return null;
        }

        return json_decode($probe->output(), true, flags: JSON_THROW_ON_ERROR);
    }

    public function rejectionReason(string $path): ?string
    {
        $metadata = $this->probe($path);
        if ($metadata === null) {
            return self::UNREADABLE_VIDEO;
        }
        $streams = collect($metadata['streams'] ?? []);
        $video = $streams->first(fn ($stream) => $stream['codec_type'] === 'video' && empty($stream['disposition']['attached_pic']));
        $audio = $streams->firstWhere('codec_type', 'audio');
        $duration = (float) ($metadata['format']['duration'] ?? 0);

        if (!$video || !$audio) {
            return 'Include both a video track and an audio track.';
        }

        if (($video['codec_name'] ?? null) !== 'h264' || ($audio['codec_name'] ?? null) !== 'aac') {
            return 'Export as an MP4 with H.264 video and AAC audio for browser playback.';
        }

        $dimensions = [(int) ($video['width'] ?? 0), (int) ($video['height'] ?? 0)];
        // Allow a two-pixel crop on the short edge of a 480p export.
        if (min($dimensions) < 478 || max($dimensions) < 640) {
            return 'Export at 640 × 480 or higher, or 480 × 640 for portrait video.';
        }

        if ((float) ($audio['duration'] ?? 0) < $duration * 0.8) {
            return 'Include audio for most of the recording and export the MP4 again.';
        }

        if ((float) ($video['duration'] ?? 0) < $duration * 0.8) {
            return 'Include video for most of the recording and export the MP4 again.';
        }

        $check = Process::path(dirname($path))->timeout(195)->run([
            config('demo-videos.ffmpeg'), '-nostdin', '-hide_banner', '-nostats', '-xerror',
            '-protocol_whitelist', 'file', '-f', 'mov', '-enable_drefs', '0', '-i', $path,
            '-map', '0:'.$video['index'], '-map', '0:'.$audio['index'],
            '-vf', 'scale=320:-2:flags=fast_bilinear,blackdetect=d=0.5',
            '-af', 'silencedetect=n=-45dB:d=0.5,astats=measure_perchannel=none:measure_overall=Noise_floor,volumedetect',
            '-f', 'null', '-',
        ]);

        if ($check->failed()) {
            if ($check->exitCode() !== 1) {
                throw new RuntimeException('The video quality checker could not run.');
            }

            return 'The audio or video could not be decoded. Export the recording again.';
        }

        $output = $check->errorOutput();
        if (!preg_match('/mean_volume:\s*(-?[\d.]+) dB/', $output, $volume) || (float) $volume[1] < -35
            || ($duration > 0 && $this->detectedDuration($output, 'silence_duration') >= $duration * 0.8)) {
            return 'The audio is too quiet or mostly silent. Check the microphone level and record again.';
        }

        if ($duration > 0 && $this->detectedDuration($output, 'black_duration') >= $duration * 0.8) {
            return 'Most of the recording is black. Check the camera or screen capture and record again.';
        }

        if (!preg_match('/Noise floor dB:\s*(-inf|-?\d+(?:\.\d+)?)\s*$/mi', $output, $noiseFloor)) {
            throw new RuntimeException('The quality checker did not report an audio noise floor.');
        }

        if (strtolower($noiseFloor[1]) !== '-inf' && (float) $noiseFloor[1] > self::MAX_NOISE_FLOOR_DBFS) {
            return 'The recording has a high background audio level. Record in a quieter room or move the microphone closer.';
        }

        $scores = Process::path(base_path())->timeout(50)->run([
            config('demo-videos.python'), base_path('scripts/review_demo.py'),
            config('demo-videos.ffmpeg'), $path, (string) $duration,
            (string) $video['index'], (string) $audio['index'],
        ])->throw()->output();
        $scores = json_decode($scores, true, flags: JSON_THROW_ON_ERROR);
        foreach (['picture', 'speech'] as $metric) {
            if (! is_numeric($scores[$metric] ?? null) || ! is_finite((float) $scores[$metric])) {
                throw new RuntimeException('Missing AI quality score.');
            }
        }

        $flags = [];
        if ($scores['picture'] > config('demo-videos.max_brisque')) {
            $flags[] = 'image clarity';
        }
        if ($scores['speech'] < config('demo-videos.min_dnsmos')) {
            $flags[] = 'speech quality';
        }
        if ($flags) {
            throw new ManualDemoReview('AI flagged '.implode(' and ', $flags).'. Waiting for an administrator to review the recording.');
        }

        return null;
    }

    private function detectedDuration(string $output, string $metric): float
    {
        preg_match_all('/'.preg_quote($metric, '/').':\s*([\d.]+)/', $output, $matches);

        return array_sum($matches[1]);
    }
}
