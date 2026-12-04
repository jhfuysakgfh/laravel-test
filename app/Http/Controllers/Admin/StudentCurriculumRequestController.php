<?php

namespace App\Http\Controllers\Admin;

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

        return back()->with('success', 'Request status updated.');
    }
}
