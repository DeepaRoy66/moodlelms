<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\Attendance;
use App\Models\Course;
use App\Models\Mark;
use App\Models\Material;
use App\Models\Notice;
use App\Models\Submission;
use App\Models\SubmissionAttempt;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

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

        $assignments = $course->assignments()
            ->where(function ($query) use ($uid) {
                $query->whereIn('status', ['published', 'closed'])
                    ->orWhereHas('submissions', fn ($submissions) => $submissions->where('user_id', $uid));
            })
            ->with(['submissions' => fn ($query) => $query->where('user_id', $uid)])
            ->latest()->get();
        $mine = $assignments->mapWithKeys(fn ($assignment) => [$assignment->id => $assignment->submissions->first()])->filter();

        return view('student_course', [
            'course' => $course,
            'materials' => $course->materials()->latest()->get(),
            'assignments' => $assignments,
            'mine' => $mine,
            'marks' => Mark::where('course_id', $course->id)->where('user_id', $uid)->latest()->get(),
            'attendance' => $att,
            'attPercent' => $att->count() ? round($att->where('present', true)->count() / $att->count() * 100) : 0,
        ]);
    }

    public function assignment(Assignment $assignment)
    {
        $this->enrolled($assignment->course);
        $submission = Submission::where('assignment_id', $assignment->id)
            ->where('user_id', auth()->id())->with('attempts')->first();
        abort_if($assignment->status === 'draft' && !$submission, 404);

        return view('student_assignment', compact('assignment', 'submission'));
    }

    public function submit(Request $r, Assignment $assignment)
    {
        $this->enrolled($assignment->course);
        abort_unless($assignment->status === 'published', 403, 'This assignment is not accepting submissions.');

        $today = now()->toDateString();
        if ($assignment->available_from && $today < $assignment->available_from->toDateString()) {
            throw ValidationException::withMessages(['assignment' => 'This assignment is not open yet.']);
        }
        if ($assignment->available_until && $today > $assignment->available_until->toDateString()) {
            throw ValidationException::withMessages(['assignment' => 'The submission window has closed.']);
        }
        $late = $assignment->due_date && $today > $assignment->due_date->toDateString();
        if ($late && !$assignment->allow_late) {
            throw ValidationException::withMessages(['assignment' => 'The due date has passed and late submissions are not allowed.']);
        }

        $existing = Submission::where('assignment_id', $assignment->id)->where('user_id', auth()->id())->first();
        $nextAttempt = ($existing?->attempt_count ?? 0) + 1;
        if ($nextAttempt > $assignment->max_attempts) {
            throw ValidationException::withMessages(['assignment' => 'You have used all allowed submission attempts.']);
        }

        $answerField = 'answer_'.$assignment->id;
        $fileField = 'file_'.$assignment->id;
        $rules = [$answerField => 'nullable|string|max:50000', $fileField => 'nullable|file|max:20480'];
        if ($assignment->submission_type === 'text') {
            $rules[$answerField] = 'required|string|max:50000';
            $rules[$fileField] = 'prohibited';
        } elseif ($assignment->submission_type === 'file') {
            $rules[$answerField] = 'prohibited';
            $rules[$fileField] = 'required|file|max:20480';
        }
        $r->validate($rules);
        $answer = $r->input($answerField);
        $hasFile = $r->hasFile($fileField);
        if ($assignment->submission_type === 'both' && !$r->filled($answerField) && !$hasFile) {
            throw ValidationException::withMessages([$answerField => 'Write an answer or attach a file.']);
        }

        $filePath = $hasFile ? $r->file($fileField)->store('submissions', 'local') : null;
        $fileName = $hasFile ? mb_substr(basename(str_replace('\\', '/', $r->file($fileField)->getClientOriginalName())), 0, 255) : null;
        $submittedAt = now();

        try {
            $submission = DB::transaction(function () use ($assignment, $answer, $nextAttempt, $filePath, $fileName, $submittedAt) {
                $submission = Submission::updateOrCreate(
                    ['assignment_id' => $assignment->id, 'user_id' => auth()->id()],
                    [
                        'answer' => $answer,
                        'file_path' => $filePath,
                        'file_name' => $fileName,
                        'attempt_count' => $nextAttempt,
                        'submitted_at' => $submittedAt,
                        'grade' => null,
                        'grade_out_of' => null,
                        'feedback' => null,
                        'graded_at' => null,
                    ]
                );

                SubmissionAttempt::create([
                    'submission_id' => $submission->id,
                    'attempt_number' => $nextAttempt,
                    'answer' => $answer,
                    'file_path' => $filePath,
                    'file_name' => $fileName,
                    'submitted_at' => $submittedAt,
                ]);

                return $submission;
            });
        } catch (\Throwable $exception) {
            if ($filePath) {
                Storage::disk('local')->delete($filePath);
            }
            throw $exception;
        }

        foreach ($assignment->course->teachers as $t) {
            Notice::create(['user_id' => $t->id, 'message' => auth()->user()->name . " submitted attempt {$nextAttempt}: {$assignment->title}"]);
        }
        return back()->with('ok', "Attempt {$nextAttempt} submitted successfully.");
    }

    public function downloadMaterial(Material $material)
    {
        $user = auth()->user();
        $role = $user->role;
        abort_unless(in_array($role, ['teacher', 'student']) && $user->courses()
            ->where('courses.id', $material->course_id)
            ->wherePivot('role', $role)->exists(), 403);
        abort_unless($material->file_path, 404);

        return $this->downloadCourseFile($material->file_path);
    }

    public function downloadSubmission(Submission $submission)
    {
        $submission->loadMissing('assignment.course');
        $user = auth()->user();
        $isOwner = $user->role === 'student' && $submission->user_id === $user->id;
        $isCourseTeacher = $user->role === 'teacher' && $user->courses()
            ->where('courses.id', $submission->assignment->course_id)
            ->wherePivot('role', 'teacher')->exists();
        abort_unless($isOwner || $isCourseTeacher, 403);
        abort_unless($submission->file_path, 404);

        return $this->downloadCourseFile($submission->file_path, $submission->file_name);
    }

    public function downloadAttempt(Submission $submission, SubmissionAttempt $attempt)
    {
        abort_unless($attempt->submission_id === $submission->id, 404);
        $submission->loadMissing('assignment.course');
        $user = auth()->user();
        $isOwner = $user->role === 'student' && $submission->user_id === $user->id;
        $isCourseTeacher = $user->role === 'teacher' && $user->courses()
            ->where('courses.id', $submission->assignment->course_id)->wherePivot('role', 'teacher')->exists();
        abort_unless($isOwner || $isCourseTeacher, 403);
        abort_unless($attempt->file_path, 404);

        return $this->downloadCourseFile($attempt->file_path, $attempt->file_name);
    }

    public function downloadAssignmentFile(Assignment $assignment)
    {
        $user = auth()->user();
        $isCourseMember = $user->courses()->where('courses.id', $assignment->course_id)->wherePivot('role', $user->role)->exists();
        abort_unless(in_array($user->role, ['teacher', 'student']) && $isCourseMember, 403);
        abort_unless($assignment->attachment_path, 404);
        if ($user->role === 'student') {
            $hasSubmission = $assignment->submissions()->where('user_id', $user->id)->exists();
            $notYetAvailable = $assignment->available_from && now()->toDateString() < $assignment->available_from->toDateString();
            abort_if(($assignment->status === 'draft' || $notYetAvailable) && !$hasSubmission, 404);
        }

        return $this->downloadCourseFile($assignment->attachment_path, $assignment->attachment_name);
    }

    private function downloadCourseFile(string $path, ?string $name = null)
    {
        $disk = Storage::disk('local')->exists($path) ? 'local' : 'public';
        abort_unless(Storage::disk($disk)->exists($path), 404);

        return Storage::disk($disk)->download($path, $name ?: basename($path));
    }
}
