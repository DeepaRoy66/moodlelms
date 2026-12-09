<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\Attendance;
use App\Models\Course;
use App\Models\Mark;
use App\Models\Material;
use App\Models\Notice;
use Illuminate\Http\Request;

class TeacherController extends Controller
{
    private function own(Course $course): void
    {
        abort_unless(auth()->user()->courses()->where('courses.id', $course->id)->exists(), 403);
    }

    private function notifyStudents(Course $course, string $msg): void
    {
        foreach ($course->students as $s) {
            Notice::create(['user_id' => $s->id, 'message' => $msg]);
        }
    }

    public function course(Request $r, Course $course)
    {
        $this->own($course);
        $date = $r->query('date', now()->toDateString());
        return view('teacher_course', [
            'course' => $course,
            'date' => $date,
            'students' => $course->students()->orderBy('name')->get(),
            'materials' => $course->materials()->latest()->get(),
            'assignments' => $course->assignments()->with('submissions.user')->latest()->get(),
            'attendance' => Attendance::where('course_id', $course->id)->where('date', $date)->pluck('present', 'user_id'),
            'marks' => Mark::with('user')->where('course_id', $course->id)->latest()->get(),
        ]);
    }

    public function storeMaterial(Request $r, Course $course)
    {
        $this->own($course);
        $d = $r->validate([
            'title' => 'required|string|max:255',
            'link' => 'nullable|url',
            'file' => 'nullable|file|max:20480',
        ]);
        $path = $r->hasFile('file') ? $r->file('file')->store('materials', 'public') : null;
        Material::create(['course_id' => $course->id, 'title' => $d['title'], 'link' => $d['link'] ?? null, 'file_path' => $path]);
        $this->notifyStudents($course, "New material in {$course->title}: {$d['title']}");
        return back()->with('ok', 'Material uploaded.');
    }

    public function storeAssignment(Request $r, Course $course)
    {
        $this->own($course);
        $d = $r->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'due_date' => 'nullable|date',
        ]);
        Assignment::create($d + ['course_id' => $course->id]);
        $this->notifyStudents($course, "New assignment in {$course->title}: {$d['title']}");
        return back()->with('ok', 'Assignment created.');
    }

    public function saveAttendance(Request $r, Course $course)
    {
        $this->own($course);
        $d = $r->validate(['date' => 'required|date', 'present' => 'nullable|array']);
        $present = $d['present'] ?? [];
        foreach ($course->students as $s) {
            Attendance::updateOrCreate(
                ['course_id' => $course->id, 'user_id' => $s->id, 'date' => $d['date']],
                ['present' => in_array($s->id, $present)]
            );
        }
        return redirect()->route('teacher.course', [$course, 'date' => $d['date']])->with('ok', 'Attendance saved.');
    }

    public function giveMarks(Request $r, Course $course)
    {
        $this->own($course);
        $d = $r->validate([
            'user_id' => 'required|exists:users,id',
            'title' => 'required|string|max:255',
            'marks' => 'required|numeric|min:0',
            'out_of' => 'required|numeric|min:1',
        ]);
        abort_unless($course->students()->where('users.id', $d['user_id'])->exists(), 422, 'Not a student of this course.');
        Mark::create($d + ['course_id' => $course->id]);
        Notice::create(['user_id' => $d['user_id'], 'message' => "Marks posted in {$course->title}: {$d['title']} ({$d['marks']}/{$d['out_of']})"]);
        return back()->with('ok', 'Marks saved.');
    }
}
