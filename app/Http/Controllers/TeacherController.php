<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\Attendance;
use App\Models\Course;
use App\Models\Mark;
use App\Models\Material;
use App\Models\Notice;
use App\Models\Submission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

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
        $date = $r->validate(['date' => 'nullable|date|before_or_equal:today'])['date'] ?? now()->toDateString();
        return view('teacher_course', [
            'course' => $course,
            'date' => $date,
            'students' => $course->students()->orderBy('name')->get(),
            'materials' => $course->materials()->latest()->get(),
            'assignments' => $course->assignments()->with('submissions')->latest()->get(),
            'attendance' => Attendance::where('course_id', $course->id)->where('date', $date)->pluck('present', 'user_id'),
            'marks' => Mark::with('user')->where('course_id', $course->id)->latest()->get(),
        ]);
    }

    public function createAssignment(Course $course)
    {
        $this->own($course);

        return view('teacher_assignment_form', ['course' => $course, 'assignment' => null]);
    }

    public function editAssignment(Course $course, Assignment $assignment)
    {
        $this->own($course);
        abort_unless($assignment->course_id === $course->id, 404);

        return view('teacher_assignment_form', compact('course', 'assignment'));
    }

    public function reviewAssignment(Course $course, Assignment $assignment)
    {
        $this->own($course);
        abort_unless($assignment->course_id === $course->id, 404);

        $assignment->load(['submissions.user', 'submissions.attempts']);

        return view('teacher_assignment_review', [
            'course' => $course,
            'assignment' => $assignment,
            'students' => $course->students()->orderBy('name')->get(),
        ]);
    }

    public function storeMaterial(Request $r, Course $course)
    {
        $this->own($course);
        $d = $r->validate([
            'title' => 'required|string|max:255',
            'link' => 'nullable|url:https|max:2048',
            'file' => 'nullable|file|max:20480',
        ]);
        if (!$r->hasFile('file') && empty($d['link'])) {
            return back()->withErrors(['file' => 'Add a file or a valid link before publishing this material.'])->withInput();
        }
        $path = $r->hasFile('file') ? $r->file('file')->store('materials', 'local') : null;
        Material::create(['course_id' => $course->id, 'title' => $d['title'], 'link' => $d['link'] ?? null, 'file_path' => $path]);
        $this->notifyStudents($course, "New material in {$course->title}: {$d['title']}");
        return back()->with('ok', 'Material uploaded.');
    }

    public function storeAssignment(Request $r, Course $course)
    {
        $this->own($course);
        $d = $this->validatedAssignment($r);
        $d['max_attempts'] = 1;
        $attachment = $r->hasFile('attachment') ? $r->file('attachment')->store('assignments', 'local') : null;
        $assignment = Assignment::create($d + [
            'course_id' => $course->id,
            'attachment_path' => $attachment,
            'attachment_name' => $attachment ? mb_substr(basename(str_replace('\\', '/', $r->file('attachment')->getClientOriginalName())), 0, 255) : null,
        ]);

        if ($assignment->status === 'published') {
            $this->notifyStudents($course, "New assignment in {$course->title}: {$assignment->title}");
        }

        return redirect()->route('teacher.course', $course)->with('ok', $assignment->status === 'draft' ? 'Assignment saved as a draft.' : 'Assignment published.');
    }

    public function updateAssignment(Request $r, Course $course, Assignment $assignment)
    {
        $this->own($course);
        abort_unless($assignment->course_id === $course->id, 404);

        $editPrefix = 'edit_'.$assignment->id.'_';
        $d = $this->validatedAssignment($r, $editPrefix);
        $d['max_attempts'] = $assignment->max_attempts;
        $highestGrade = $assignment->submissions()->max('grade');
        if ($highestGrade !== null && $d['points_possible'] < $highestGrade) {
            throw ValidationException::withMessages([$editPrefix.'points_possible' => 'Maximum points cannot be lower than a grade already returned.']);
        }
        $oldPath = $assignment->attachment_path;
        if ($r->hasFile($editPrefix.'attachment')) {
            $d['attachment_path'] = $r->file($editPrefix.'attachment')->store('assignments', 'local');
            $d['attachment_name'] = mb_substr(basename(str_replace('\\', '/', $r->file($editPrefix.'attachment')->getClientOriginalName())), 0, 255);
        } elseif ($r->boolean($editPrefix.'remove_attachment')) {
            $d['attachment_path'] = null;
            $d['attachment_name'] = null;
        }

        $wasDraft = $assignment->status === 'draft';
        $wasVisible = in_array($assignment->status, ['published', 'closed']);
        $assignment->update($d);
        if ($oldPath && $oldPath !== $assignment->attachment_path) {
            Storage::disk('local')->delete($oldPath);
            Storage::disk('public')->delete($oldPath);
        }
        $changedForStudents = $assignment->wasChanged([
            'title', 'description', 'available_from', 'due_date', 'available_until',
            'points_possible', 'submission_type', 'max_attempts', 'allow_late',
            'status', 'attachment_path', 'attachment_name',
        ]);
        if (($wasDraft && in_array($assignment->status, ['published', 'closed']))
            || (($wasVisible || in_array($assignment->status, ['published', 'closed'])) && $changedForStudents)) {
            $this->notifyStudents($course, "Assignment updated in {$course->title}: {$assignment->title}. Review the current instructions and dates.");
        }

        return redirect()->route('teacher.assignment.show', [$course, $assignment])->with('ok', 'Assignment updated.');
    }

    private function validatedAssignment(Request $r, string $prefix = ''): array
    {
        $rules = [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:50000',
            'available_from' => 'nullable|date',
            'due_date' => 'nullable|date',
            'available_until' => 'nullable|date',
            'points_possible' => 'required|numeric|gt:0|max:100000',
            'submission_type' => 'required|in:text,file,both',
            'allow_late' => 'nullable|boolean',
            'status' => 'required|in:draft,published,closed',
            'attachment' => 'nullable|file|max:20480',
            'remove_attachment' => 'nullable|boolean',
        ];
        $prefixedRules = [];
        foreach ($rules as $field => $rule) {
            $prefixedRules[$prefix.$field] = $rule;
        }
        $validated = $r->validate($prefixedRules);
        $d = [];
        foreach (array_keys($rules) as $field) {
            $d[$field] = $validated[$prefix.$field] ?? null;
        }

        $opens = !empty($d['available_from']) ? Carbon::parse($d['available_from'])->startOfDay() : null;
        $due = !empty($d['due_date']) ? Carbon::parse($d['due_date'])->startOfDay() : null;
        $closes = !empty($d['available_until']) ? Carbon::parse($d['available_until'])->startOfDay() : null;
        if ($opens && $due && $due->lt($opens)) {
            throw ValidationException::withMessages([$prefix.'due_date' => 'The due date must be on or after the opening date.']);
        }
        if ($opens && $closes && $closes->lt($opens)) {
            throw ValidationException::withMessages([$prefix.'available_until' => 'The availability end date must be on or after the opening date.']);
        }

        unset($d['attachment'], $d['remove_attachment']);
        $d['allow_late'] = $r->boolean($prefix.'allow_late');

        return $d;
    }

    public function saveAttendance(Request $r, Course $course)
    {
        $this->own($course);
        $d = $r->validate([
            'date' => 'required|date|before_or_equal:today',
            'present' => 'nullable|array',
            'present.*' => 'required|integer|distinct',
        ]);
        $students = $course->students()->get();
        $present = $d['present'] ?? [];
        abort_if(array_diff($present, $students->pluck('id')->all()), 422, 'Attendance includes a student who is not enrolled in this course.');
        foreach ($students as $s) {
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
            'marks' => 'required|numeric|min:0|lte:out_of',
            'out_of' => 'required|numeric|gt:0|max:100000',
        ]);
        abort_unless($course->students()->where('users.id', $d['user_id'])->exists(), 422, 'Not a student of this course.');
        Mark::create($d + ['course_id' => $course->id]);
        Notice::create(['user_id' => $d['user_id'], 'message' => "Marks posted in {$course->title}: {$d['title']} ({$d['marks']}/{$d['out_of']})"]);
        return back()->with('ok', 'Marks saved.');
    }

    public function gradeSubmission(Request $r, Submission $submission)
    {
        $submission->loadMissing('assignment.course');
        $this->own($submission->assignment->course);

        $gradeField = 'grade_'.$submission->id;
        $feedbackField = 'feedback_'.$submission->id;
        $d = $r->validate([
            $gradeField => 'required|numeric|min:0',
            $feedbackField => 'nullable|string|max:10000',
        ]);
        if ($d[$gradeField] > $submission->assignment->points_possible) {
            throw ValidationException::withMessages([$gradeField => 'The grade cannot exceed this assignment maximum.']);
        }

        $submission->update([
            'grade' => $d[$gradeField],
            'feedback' => $d[$feedbackField] ?? null,
            'grade_out_of' => $submission->assignment->points_possible,
            'graded_at' => now(),
        ]);
        Notice::create([
            'user_id' => $submission->user_id,
            'message' => "Your submission for {$submission->assignment->title} has been graded.",
        ]);

        return back()->with('ok', 'Submission grade saved.');
    }
}
