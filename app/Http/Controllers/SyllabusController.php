<?php

namespace App\Http\Controllers;

use App\Models\DemoVideo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\File;
use Throwable;

class SyllabusController extends Controller
{
    public function storeDemo(Request $request, DemoVideo $demoVideo)
    {
        abort_unless($demoVideo->user_id === $request->user()->id, 404);
        $path = $this->storePdf($request, 'demo-syllabi');

        try {
            $previous = DB::transaction(function () use ($demoVideo, $path) {
                $video = DemoVideo::lockForUpdate()->findOrFail($demoVideo->id);
                $previous = $video->syllabus_path;
                $video->forceFill(['syllabus_path' => $path])->save();

                return $previous;
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        if ($previous !== null) {
            Storage::disk('local')->delete($previous);
        }

        return back()->with('success', 'Demo syllabus saved.');
    }

    public function removeDemo(Request $request, DemoVideo $demoVideo)
    {
        abort_unless($demoVideo->user_id === $request->user()->id, 404);
        $previous = DB::transaction(function () use ($demoVideo) {
            $video = DemoVideo::lockForUpdate()->findOrFail($demoVideo->id);
            $previous = $video->syllabus_path;
            $video->forceFill(['syllabus_path' => null])->save();

            return $previous;
        });

        if ($previous !== null) {
            Storage::disk('local')->delete($previous);
        }

        return back()->with('success', 'Demo syllabus removed.');
    }

    public function downloadDemo(Request $request, DemoVideo $demoVideo)
    {
        $user = $request->user();
        abort_unless($user->role === 'teacher'
            ? $demoVideo->user_id === $user->id
            : $demoVideo->review_status === DemoVideo::APPROVED && $demoVideo->hasMedia(), 404);

        return $this->downloadPdf($demoVideo->syllabus_path, 'demo-syllabus.pdf');
    }

    public function requests(Request $request)
    {
        $user = $request->user();
        $syllabi = DB::table('student_syllabus_requests')
            ->when($user->role === 'student', fn ($query) => $query->where('student_id', $user->id))
            ->select('id', 'title', 'created_at')->latest('id')->simplePaginate(20);

        return view('syllabi.requests', compact('user', 'syllabi'));
    }

    public function storeRequest(Request $request)
    {
        $data = $request->validate(['title' => ['required', 'string', 'max:150']]);
        $path = $this->storePdf($request, 'requested-syllabi');

        try {
            DB::table('student_syllabus_requests')->insert([
                'student_id' => $request->user()->id,
                'title' => $data['title'],
                'path' => $path,
                'created_at' => now(),
            ]);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        return redirect()->route('student.syllabi.index')->with('success', 'Your syllabus is available to teachers.');
    }

    public function downloadRequest(Request $request, int $syllabus)
    {
        $user = $request->user();
        $entry = DB::table('student_syllabus_requests')
            ->when($user->role === 'student', fn ($query) => $query->where('student_id', $user->id))
            ->find($syllabus);
        abort_unless($entry, 404);

        return $this->downloadPdf($entry->path, 'requested-syllabus.pdf');
    }

    private function storePdf(Request $request, string $folder): string
    {
        $data = $request->validate(['syllabus' => ['required', File::types(['pdf'])->max('10mb')]]);
        $path = $data['syllabus']->store($folder, ['disk' => 'local', 'visibility' => 'private']);
        abort_if($path === false, 500, 'Unable to save the syllabus.');

        return $path;
    }

    private function downloadPdf(?string $path, string $filename)
    {
        $disk = Storage::disk('local');
        abort_unless($path && $disk->exists($path), 404);

        return $disk->download($path, $filename, [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
