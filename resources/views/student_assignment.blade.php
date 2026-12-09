@extends('layouts.app')
@section('title', $assignment->title)
@section('content')
@php
    $today = now()->toDateString();
    $notOpen = $assignment->available_from && $today < $assignment->available_from->toDateString();
    $windowClosed = $assignment->available_until && $today > $assignment->available_until->toDateString();
    $isLate = $assignment->due_date && $today > $assignment->due_date->toDateString();
    $attemptsUsed = $submission?->attempt_count ?? 0;
    $attemptsLeft = max(0, $assignment->max_attempts - $attemptsUsed);
    $canSubmit = $assignment->status === 'published' && !$notOpen && !$windowClosed && $attemptsLeft > 0 && (!$isLate || $assignment->allow_late);
@endphp
<div class="page-heading student-assignment-heading">
    <a class="back-link" href="{{ route('student.course', $assignment->course) }}#assignments">Back to course assignments</a>
    <h1>{{ $assignment->title }}</h1>
    <div class="student-assignment-facts"><span>{{ $assignment->due_date ? 'Due '.$assignment->due_date->format('M j, Y') : 'No due date' }}</span><span>{{ $assignment->points_possible + 0 }} points</span><span>{{ $assignment->submission_type === 'text' ? 'Online text' : ($assignment->submission_type === 'file' ? 'File upload' : 'Text or file') }}</span><span>{{ $assignment->allow_late ? 'Late work accepted' : 'Late work not accepted' }}</span>
        @if($assignment->status === 'closed')<span class="state-pill state-late">Closed</span>
        @elseif($notOpen)<span class="state-pill state-pending">Opens {{ $assignment->available_from->format('M j, Y') }}</span>
        @elseif($submission?->graded_at)<span class="state-pill state-complete">Graded</span>
        @elseif($submission)<span class="state-pill state-complete">Submitted</span>
        @elseif($isLate)<span class="state-pill state-late">{{ $assignment->allow_late && !$windowClosed ? 'Late accepted' : 'Past due' }}</span>
        @else<span class="state-pill state-pending">Open</span>@endif
    </div>
</div>

<div class="student-assignment-layout">
    <main class="student-assignment-main-content">
        @if($assignment->description)
            <section class="assignment-detail-section"><h2>Instructions</h2><div class="assignment-description">{{ $assignment->description }}</div></section>
        @endif
        @if($assignment->attachment_path)
            <section class="assignment-detail-section"><h2>Course handout</h2><a class="text-action" href="{{ route('assignments.download', $assignment) }}">Download {{ $assignment->attachment_name }}</a></section>
        @endif

        @if($submission)
            <section class="assignment-detail-section"><h2>Your submission</h2>
                <p class="submission-receipt-line">Submitted {{ optional($submission->submitted_at)->format('M j, Y g:i A') }} @if($submission->submitted_at && $assignment->due_date && $submission->submitted_at->toDateString() > $assignment->due_date->toDateString()) <span class="state-pill state-late">Late</span>@endif</p>
                @if($submission->answer)<p class="student-answer-copy">{{ $submission->answer }}</p>@endif
                @if($submission->file_path)<a class="text-action" href="{{ route('submissions.download', $submission) }}">Download {{ $submission->file_name ?: 'your submitted file' }}</a>@endif
                @if($submission->attempts->count() > 1)<details class="attempt-history"><summary>Previous attempts</summary>@foreach($submission->attempts->skip(1) as $attempt)<div class="attempt-history-item"><strong>Attempt {{ $attempt->attempt_number }}</strong><span>{{ $attempt->submitted_at->format('M j, Y g:i A') }}</span>@if($attempt->file_path)<a href="{{ route('submissions.attempts.download', [$submission, $attempt]) }}">{{ $attempt->file_name ?: 'Download file' }}</a>@endif @if($attempt->answer)<p>{{ $attempt->answer }}</p>@endif</div>@endforeach</details>@endif
            </section>
            <section class="assignment-detail-section"><h2>Grade and feedback</h2>
                @if($submission->graded_at)<div class="returned-grade"><strong>{{ $submission->grade + 0 }} / {{ $submission->grade_out_of + 0 }}</strong><span>Returned {{ $submission->graded_at->format('M j, Y') }}</span></div>@if($submission->feedback)<p class="teacher-feedback">{{ $submission->feedback }}</p>@endif
                @else<p class="muted-copy">Your teacher has not returned a grade yet.</p>@endif
            </section>
        @endif

        @if($canSubmit)
            <section class="assignment-detail-section submit-section"><h2>{{ $submission ? 'Submit another attempt' : 'Submit your work' }}</h2>
                <p class="muted-copy">{{ $assignment->submission_type === 'text' ? 'Enter your response below.' : ($assignment->submission_type === 'file' ? 'Upload one file, up to 20 MB.' : 'Enter a response or attach a file, up to 20 MB.') }}</p>
                <form method="POST" action="{{ route('student.submit', $assignment) }}" enctype="multipart/form-data" class="student-assignment-form">@csrf
                    @if($assignment->submission_type !== 'file')<label class="field"><span>Your response @if($assignment->submission_type === 'text')<small>Required</small>@else<small>Optional with a file</small>@endif</span><textarea name="answer_{{ $assignment->id }}" rows="7" maxlength="50000" class="form-control" @if($assignment->submission_type === 'text') required @endif>{{ old('answer_'.$assignment->id, $submission?->answer) }}</textarea></label>@endif
                    @if($assignment->submission_type !== 'text')<label class="field"><span>File @if($assignment->submission_type === 'file')<small>Required</small>@endif</span><input type="file" name="file_{{ $assignment->id }}" class="form-control" @if($assignment->submission_type === 'file') required @endif></label>@endif
                    <button class="btn btn-primary">{{ $submission ? 'Submit attempt' : 'Submit assignment' }}</button>
                </form>
            </section>
        @elseif(!$submission && $notOpen)
            <section class="assignment-detail-section"><p class="assignment-lock-message">This assignment opens on {{ $assignment->available_from->format('M j, Y') }}.</p></section>
        @elseif(!$submission && ($windowClosed || ($isLate && !$assignment->allow_late) || $assignment->status === 'closed'))
            <section class="assignment-detail-section"><p class="assignment-lock-message">The submission window has closed. Contact your teacher if you need an extension.</p></section>
        @elseif($submission && $assignment->status !== 'published')
            <section class="assignment-detail-section"><p class="assignment-lock-message">This assignment is no longer accepting attempts.</p></section>
        @elseif($submission && $attemptsLeft === 0)
            <section class="assignment-detail-section"><p class="assignment-lock-message">All allowed attempts have been used.</p></section>
        @endif
    </main>

</div>
@endsection
