<?php

namespace App\Http\Controllers\Admin;

use App\Models\DemoVideo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class DeleteDemoVideoController
{
    public function __invoke(Request $request, DemoVideo $demoVideo)
    {
        abort_unless($request->user()->isAdmin(), 403);
        $request->validate(['confirm_delete' => ['required', 'string', 'in:DELETE']]);

        DB::transaction(function () use ($demoVideo) {
            $video = DemoVideo::lockForUpdate()->findOrFail($demoVideo->id);
            $disk = Storage::disk('local');
            $paths = [];
            foreach (['file_path' => 'demo-videos', 'syllabus_path' => 'demo-syllabi'] as $field => $folder) {
                $path = $video->$field;
                if (!$path) {
                    continue;
                }
                if (!str_starts_with($path, $folder.'/') || str_contains($path, '..') || str_contains($path, '\\')) {
                    throw ValidationException::withMessages(['video' => 'Unexpected storage path. Check the demo files before deleting.']);
                }
                if (!DemoVideo::whereKeyNot($video->id)->where($field, $path)->exists()) {
                    $paths[] = $path;
                }
            }

            // Keep gateway references for reconciliation, including late captures.
            DB::table('demo_test_checkout_orders')->where('demo_video_id', $video->id)
                ->where('is_live', true)->update(['demo_video_id' => null]);

            // Foreign keys remove subscriptions, class mappings and sandbox orders.
            // Existing live class records are detached, not cancelled.
            \App\Services\CurriculumFulfilment::withdrawn($video);
            $video->delete();

            $streams = 'demo-video-streams/'.$video->id;
            if ($disk->directoryExists($streams) && !$disk->deleteDirectory($streams)) {
                throw ValidationException::withMessages(['video' => 'Could not remove the video streams. Retry deletion.']);
            }
            foreach ($paths as $path) {
                if ($disk->fileExists($path) && !$disk->delete($path)) {
                    throw ValidationException::withMessages(['video' => 'Could not remove all files. Retry deletion.']);
                }
            }
        });

        return back()->with('success', 'Demo video permanently deleted.');
    }
}
