<?php

namespace App\Http\Controllers\Admin;

use App\Models\PortalNotification;
use App\Models\User;
use App\Http\Controllers\Controller;
use App\Models\StudentCurriculumRequest;
use Illuminate\Http\Request;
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

        $curriculumRequest->status = $data['status'];
        $curriculumRequest->save();
        if ($curriculumRequest->wasChanged('status')) {
            PortalNotification::deliver(User::where('role', 'student')->whereKey($curriculumRequest->student_id),
                'Curriculum request - '.StudentCurriculumRequest::STATUSES[$data['status']],
                $curriculumRequest->chapter, 'student.curriculum-requests.index');
        }

        return back()->with('success', 'Request status updated.');
    }
}
