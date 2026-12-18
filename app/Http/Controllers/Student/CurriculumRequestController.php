<?php

namespace App\Http\Controllers\Student;

use App\Models\PortalNotification;
use App\Models\User;
use App\Http\Controllers\Controller;
use App\Models\AcademicClass;
use App\Models\ClassSubject;
use App\Models\StudentCurriculumRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CurriculumRequestController extends Controller
{
    public function teacherIndex(Request $request)
    {
        return view('teacher.curriculum-requests', [
            'user' => $request->user(),
            'requests' => StudentCurriculumRequest::forTeachers()->with('student:id,name,role')->simplePaginate(20),
        ]);
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $class = AcademicClass::with('board')->where('is_active', true)->find($user->preferred_class_id);
        $subject = $class ? ClassSubject::available()->with('subject')
            ->where('class_id', $class->id)->find($user->preferred_class_subject_id) : null;
        $requests = StudentCurriculumRequest::where('student_id', $user->id)->latest('id')->simplePaginate(15);

        return view('student.curriculum-requests', compact('user', 'class', 'subject', 'requests'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'curriculum' => ['required', 'string', 'max:150'],
            'subject' => ['required', 'string', 'max:150'],
            'chapter' => ['required', 'string', 'max:180'],
            'details' => ['nullable', 'string', 'max:1000'],
            'additional_chapters' => ['sometimes', 'array', 'max:'.(StudentCurriculumRequest::MAX_ITEMS - 1)],
            'additional_chapters.*' => ['required', 'string', 'max:180'],
        ], [], [
            'additional_chapters.*' => 'additional chapter name',
        ]);

        $chapters = [$data['chapter'], ...array_values($data['additional_chapters'] ?? [])];
        $shared = [
            'student_id' => $request->user()->id,
            'curriculum' => $data['curriculum'],
            'subject' => $data['subject'],
            'details' => $data['details'] ?? null,
        ];

        DB::transaction(function () use ($chapters, $shared) {
            foreach ($chapters as $chapter) {
                StudentCurriculumRequest::create($shared + ['chapter' => $chapter]);
            }
            PortalNotification::deliver(User::where('role', 'admin'), 'New curriculum request',
                $shared['subject'].' - '.implode(', ', $chapters), 'admin.student-curriculum-requests.index');
        });

        return redirect()->route('student.curriculum-requests.index')
            ->with('success', trans_choice('Your curriculum request is visible to all teachers and admins.|Your :count curriculum requests are visible to all teachers and admins.', count($chapters)));
    }
}
