@extends('layouts.app')
@section('title', $assignment->title.' submissions')
@section('content')
<div class="page-heading assignment-page-heading">
    <a class="back-link" href="{{ route('teacher.course', $course) }}">Back to {{ $course->title }}</a>
    <div class="assignment-review-title"><div><h1>{{ $assignment->title }}</h1><p>{{ $assignment->due_date ? 'Due '.$assignment->due_date->format('M j, Y') : 'No due date' }} <span>·</span> {{ $assignment->points_possible + 0 }} points</p></div><span class="state-pill {{ $assignment->status === 'published' ? 'state-complete' : ($assignment->status === 'closed' ? 'state-late' : 'state-pending') }}">{{ ucfirst($assignment->status) }}</span></div>
    <div class="assignment-review-actions"><a href="{{ route('teacher.assignment.edit', [$course, $assignment]) }}" class="btn btn-outline-primary">Edit assignment</a></div>
</div>

<section class="review-section">
    <h2>Student work <span>{{ $assignment->submissions->count() }} submitted of {{ $students->count() }}</span></h2>
    <div class="submission-register review-register">
        @forelse($students as $student)
            @php
                $submission = $assignment->submissions->firstWhere('user_id', $student->id);
                $isLate = $submission && $assignment->due_date && $submission->submitted_at?->toDateString() > $assignment->due_date->toDateString();
            @endphp
            <article class="review-submission-row">
                <div class="review-student"><strong>{{ $student->name }}</strong><span>{{ $student->email }}</span></div>
                @if($submission)
                    <div class="review-work">
                        <div class="review-work-meta"><span>Latest submission</span><span>{{ optional($submission->submitted_at)->format('M j, Y g:i A') }}</span>@if($isLate)<span class="state-pill state-late">Late</span>@endif</div>
                        @if($submission->answer)<p class="submission-answer-text">{{ $submission->answer }}</p>@endif
                        @if($submission->file_path)<a href="{{ route('submissions.download', $submission) }}" class="text-action">Download {{ $submission->file_name ?: 'submission file' }}</a>@endif
                        @if($submission->attempts->count() > 1)<details class="attempt-history"><summary>Previous attempts</summary>@foreach($submission->attempts->skip(1) as $attempt)<div class="attempt-history-item"><strong>Attempt {{ $attempt->attempt_number }}</strong><span>{{ $attempt->submitted_at->format('M j, Y g:i A') }}</span>@if($attempt->file_path)<a href="{{ route('submissions.attempts.download', [$submission, $attempt]) }}">{{ $attempt->file_name ?: 'Download file' }}</a>@endif @if($attempt->answer)<p>{{ $attempt->answer }}</p>@endif</div>@endforeach</details>@endif
                    </div>
                    <form method="POST" action="{{ route('teacher.submissions.grade', $submission) }}" class="review-grade-form">@csrf
                        <label class="field"><span>Score <small>/ {{ $assignment->points_possible + 0 }}</small></span><input type="number" name="grade_{{ $submission->id }}" step="0.01" min="0" max="{{ $assignment->points_possible }}" value="{{ old('grade_'.$submission->id, $submission->grade) }}" class="form-control" required></label>
                        <label class="field"><span>Feedback</span><textarea name="feedback_{{ $submission->id }}" rows="3" maxlength="10000" class="form-control" placeholder="Feedback for the student">{{ old('feedback_'.$submission->id, $submission->feedback) }}</textarea></label>
                        <button class="btn btn-primary">{{ $submission->graded_at ? 'Update grade' : 'Return grade' }}</button>
                    </form>
                @else
                    <div class="review-missing">No submission</div>
                    <div class="review-grade-placeholder">Grade available after submission</div>
                @endif
            </article>
        @empty
            <div class="empty-state"><h3>No students enrolled</h3><p>Enroll students in the course to collect submissions.</p></div>
        @endforelse
    </div>
</section>
@endsection
