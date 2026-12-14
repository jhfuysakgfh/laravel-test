<?php

namespace App\Http\Controllers\Admin;

use App\Models\PortalNotification;
use App\Models\User;
use App\Http\Controllers\Controller;
use App\Models\StudentCurriculumRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StudentCurriculumRequestController extends Controller
{
    public function index()
    {
        $requests = StudentCurriculumRequest::with('student:id,name')
            ->orderByRaw("CASE WHEN status = 'fulfilled' THEN 1 ELSE 0 END")
            ->latest('id')->simplePaginate(20);

        return view('admin.student-curriculum-requests', compact('requests'));
    }

    public function update(Request $request, StudentCurriculumRequest $curriculumRequest)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(StudentCurriculumRequest::STATUSES))],
        ]);

        DB::transaction(function () use ($curriculumRequest, $data) {
            $item = StudentCurriculumRequest::lockForUpdate()->findOrFail($curriculumRequest->id);
            if ($data['status'] !== 'fulfilled') {
                $item->demos()->detach();
            }
            $item->status = $data['status'];
            $item->save();
            if ($item->wasChanged('status')) {
                PortalNotification::deliver(User::where('role', 'student')->whereKey($item->student_id),
                    'Curriculum request - '.StudentCurriculumRequest::STATUSES[$data['status']],
                    $item->chapter, 'student.curriculum-requests.index');
            }
        });

        return back()->with('success', 'Request status updated.');
    }
}
