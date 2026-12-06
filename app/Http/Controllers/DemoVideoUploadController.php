<?php

namespace App\Http\Controllers;

use App\Jobs\ExpireDemoVideoUpload;
use Closure;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class DemoVideoUploadController extends Controller
{
    public function start(Request $request)
    {
        $uploadRequest = $request->validate([
            'size' => ['required', 'integer', 'min:1', 'max:'.config('demo-videos.max_upload_bytes')],
            'name' => ['required', 'string', 'max:255', 'regex:/\.mp4\z/i'],
        ], ['name.regex' => 'Choose an MP4 file.'], ['size' => 'video size', 'name' => 'filename']);

        $teacherId = $request->user()->id;
        $uploadId = (string) Str::uuid();
        $directory = "demo-upload-parts/{$teacherId}/{$uploadId}";
        $deadline = now()->addDay();
        $chunkSize = config('demo-videos.upload_chunk_bytes');
        $disk = Storage::disk('local');
        abort_unless($disk->put($directory.'/upload.json', json_encode([
            'size' => (int) $uploadRequest['size'],
            'chunkSize' => $chunkSize,
            'expiresAt' => $deadline->timestamp,
        ], JSON_THROW_ON_ERROR)), 500, 'Unable to start the video upload.');

        try {
            ExpireDemoVideoUpload::dispatch($teacherId, $uploadId)->delay($deadline->copy()->addHour());
        } catch (Throwable $exception) {
            $disk->deleteDirectory($directory);
            throw $exception;
        }

        return response()->json([
            'chunkSize' => $chunkSize,
            'chunkUrl' => route('teacher.demo-video-uploads.chunk', [$uploadId, 0]),
            'finishUrl' => route('teacher.demo-video-uploads.finish', [$uploadId, 'return_to' => $request->query('return_to')]),
        ], 201);
    }

    public function chunk(Request $request, string $uploadId, int $index)
    {
        return $this->withUpload($request, $uploadId, function (FilesystemAdapter $disk, string $directory, array $upload) use ($request, $index) {
            $offset = $index * $upload['chunkSize'];
            abort_if($offset >= $upload['size'], 404);
            abort_if($disk->exists($directory.'/finished.json'), 409, 'This upload has already finished.');

            $expectedSize = min($upload['chunkSize'], $upload['size'] - $offset);
            $chunk = $request->file('chunk');
            abort_unless($chunk instanceof UploadedFile && $chunk->isValid()
                && $chunk->getSize() === $expectedSize, 422, 'The upload chunk has the wrong size.');

            $receipt = $directory.'/'.$index.'.received';
            if (!$disk->exists($receipt)) {
                $target = fopen($disk->path($directory.'/video.mp4'), 'c+b');
                $source = fopen($chunk->getPathname(), 'rb');
                try {
                    abort_unless(fseek($target, $offset) === 0
                        && stream_copy_to_stream($source, $target, $expectedSize) === $expectedSize
                        && fflush($target), 500, 'Unable to save this part of the video.');
                } finally {
                    fclose($source);
                    fclose($target);
                }
                abort_unless($disk->put($receipt, ''), 500, 'Unable to record upload progress.');
            }

            return response()->noContent();
        });
    }

    public function finish(Request $request, string $uploadId, DemoVideoController $videos)
    {
        return $this->withUpload($request, $uploadId, function (FilesystemAdapter $disk, string $directory, array $upload) use ($request, $videos) {
            $completed = $directory.'/finished.json';
            if ($disk->exists($completed)) {
                return response()->json($disk->json($completed), 201);
            }

            $chunkCount = (int) ceil($upload['size'] / $upload['chunkSize']);
            for ($index = 0; $index < $chunkCount; $index++) {
                abort_unless($disk->exists($directory.'/'.$index.'.received'), 409, 'The video still has missing chunks.');
            }

            $path = $directory.'/video.mp4';
            abort_unless($disk->exists($path) && $disk->size($path) === $upload['size'], 409, 'The saved video is incomplete.');
            $request->files->set('video', new UploadedFile($disk->path($path), 'demo.mp4', test: true));
            $request->headers->set('Accept', 'application/json');
            $response = $videos->store($request);
            abort_unless($disk->put($completed, $response->getContent()), 500, 'Unable to confirm the saved video.');

            return $response;
        });
    }

    private function withUpload(Request $request, string $uploadId, Closure $action)
    {
        $disk = Storage::disk('local');
        $directory = 'demo-upload-parts/'.$request->user()->id.'/'.$uploadId;
        $metadata = $directory.'/upload.json';
        abort_unless($disk->exists($metadata), 404);

        $upload = $disk->json($metadata);
        abort_if($upload['expiresAt'] <= now()->timestamp, 410, 'This upload expired. Start a new upload.');

        $lock = fopen($disk->path($directory.'/upload.lock'), 'c+b');
        try {
            abort_unless(flock($lock, LOCK_EX), 503, 'The video upload is busy. Try again.');

            return $action($disk, $directory, $upload);
        } finally {
            fclose($lock);
        }
    }
}
