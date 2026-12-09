<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\Attendance;
use App\Models\Course;
use App\Models\Mark;
use App\Models\Notice;
use App\Models\Submission;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    private function enrolled(Course $course): void
    {
        abort_unless(auth()->user()->courses()->where('courses.id', $course->id)->exists(), 403);
    }

    public function course(Course $course)
    {
        $this->enrolled($course);
        $uid = auth()->id();
        $att = Attendance::where('course_id', $course->id)->where('user_id', $uid)->orderByDesc('date')->get();

        return view('student_course', [
            'course' => $course,
            'materials' => $course->materials()->latest()->get(),
            'assignments' => $course->assignments()->latest()->get(),
            'mine' => Submission::where('user_id', $uid)->whereIn('assignment_id', $course->assignments()->pluck('id'))->get()->keyBy('assignment_id'),
            'marks' => Mark::where('course_id', $course->id)->where('user_id', $uid)->latest()->get(),
            'attendance' => $att,
            'attPercent' => $att->count() ? round($att->where('present', true)->count() / $att->count() * 100) : 0,
        ]);
    }

    public function submit(Request $r, Assignment $assignment)
    {
        $this->enrolled($assignment->course);
        $r->validate(['answer' => 'nullable|string', 'file' => 'nullable|file|max:20480']);
        abort_if(!$r->filled('answer') && !$r->hasFile('file'), 422, 'Write an answer or attach a file.');

        $data = ['answer' => $r->input('answer')];
        if ($r->hasFile('file')) {
            $data['file_path'] = $r->file('file')->store('submissions', 'public');
        }
        Submission::updateOrCreate(['assignment_id' => $assignment->id, 'user_id' => auth()->id()], $data);

        foreach ($assignment->course->teachers as $t) {
            Notice::create(['user_id' => $t->id, 'message' => auth()->user()->name . " submitted: {$assignment->title}"]);
        }
        return back()->with('ok', 'Assignment submitted.');
    }
}
