<?php

namespace App\Services;

use Illuminate\Support\Facades\Process;
use RuntimeException;

class DemoVideoHlsEncoder
{
    private const RENDITIONS = [
        [640, 360, 650, 900],
        [854, 480, 1100, 1500],
        [1280, 720, 2200, 3000],
        [1920, 1080, 4000, 5500],
    ];

    public function encode(string $input, string $directory): void
    {
        $command = [
            config('demo-videos.ffmpeg'), '-nostdin', '-hide_banner', '-loglevel', 'error',
            '-protocol_whitelist', 'file', '-f', 'mov', '-enable_drefs', '0', '-i', $input,
        ];
        $variants = [];

        foreach (self::RENDITIONS as $index => [$width, $height, $bitrate, $peak]) {
            array_push($command,
                '-map', '0:V:0', '-map', '0:a:0',
                "-filter:v:{$index}", "scale=w='min(iw,{$width})':h='min(ih,{$height})':force_original_aspect_ratio=decrease:force_divisible_by=2",
                "-b:v:{$index}", "{$bitrate}k", "-maxrate:v:{$index}", "{$peak}k",
                "-bufsize:v:{$index}", ($peak * 2).'k',
            );
            $variants[] = "v:{$index},a:{$index}";
        }

        array_push($command,
            '-c:v', 'libx264', '-preset', 'veryfast', '-pix_fmt', 'yuv420p',
            '-force_key_frames:v', 'expr:gte(t,n_forced*6)', '-sc_threshold', '0',
            '-c:a', 'aac', '-b:a', '96k', '-ac', '2',
            '-f', 'hls', '-hls_time', '6', '-hls_playlist_type', 'vod',
            '-hls_flags', 'independent_segments+temp_file', '-master_pl_name', 'master.m3u8',
            '-var_stream_map', implode(' ', $variants), '-hls_segment_filename', 'v%v/segment_%05d.ts',
            'v%v/index.m3u8',
        );

        $result = Process::path($directory)->timeout(1800)->run($command);
        if ($result->failed() || !is_file($directory.DIRECTORY_SEPARATOR.'master.m3u8')) {
            throw new RuntimeException('Demo video HLS encoding did not produce a playlist.');
        }
    }
}
