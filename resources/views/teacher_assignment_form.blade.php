@extends('layouts.app')
@section('title', $assignment ? 'Edit assignment' : 'Create assignment')
@section('content')
@php $formPrefix = $assignment ? 'edit_'.$assignment->id.'_' : ''; @endphp
<div class="page-heading assignment-page-heading">
    <a class="back-link" href="{{ $assignment ? route('teacher.assignment.show', [$course, $assignment]) : route('teacher.course', $course) }}">Back to {{ $assignment ? 'assignment' : 'course' }}</a>
    <h1>{{ $assignment ? 'Edit assignment' : 'Create assignment' }}</h1>
    <p>{{ $course->title }} <span>·</span> {{ $course->code }}</p>
</div>

<form method="POST" action="{{ $assignment ? route('teacher.assignment.update', [$course, $assignment]) : route('teacher.assignment', $course) }}" enctype="multipart/form-data" class="assignment-form-page">
    @csrf
    @if($assignment) @method('PUT') @endif

    <section class="form-section">
        <h2>Assignment details</h2>
        <label class="field"><span>Title</span><input name="{{ $formPrefix }}title" class="form-control" maxlength="255" value="{{ old($formPrefix.'title', $assignment?->title) }}" required></label>
        <label class="field"><span>Instructions</span><textarea name="{{ $formPrefix }}description" class="form-control" rows="6" maxlength="50000" placeholder="Explain the task, what to submit, and how it will be assessed.">{{ old($formPrefix.'description', $assignment?->description) }}</textarea></label>
        @if($assignment?->attachment_path)<p class="current-handout">Current handout: <a href="{{ route('assignments.download', $assignment) }}">{{ $assignment->attachment_name }}</a></p>@endif
        <label class="field"><span>{{ $assignment?->attachment_path ? 'Replace handout' : 'Attach a handout' }} <small>Optional · 20 MB max</small></span><input type="file" name="{{ $formPrefix }}attachment" class="form-control"></label>
        @if($assignment?->attachment_path)<label class="check-field"><input type="checkbox" name="{{ $formPrefix }}remove_attachment" value="1" class="form-check-input"><span>Remove current handout</span></label>@endif
    </section>

    <section class="form-section">
        <h2>Dates and grading</h2>
        <div class="form-grid assignment-form-grid">
            <label class="field"><span>Opens on <small>Optional</small></span><input type="date" name="{{ $formPrefix }}available_from" value="{{ old($formPrefix.'available_from', $assignment?->available_from?->format('Y-m-d')) }}" class="form-control"></label>
            <label class="field"><span>Due date <small>Optional</small></span><input type="date" name="{{ $formPrefix }}due_date" @if(!$assignment) min="{{ now()->toDateString() }}" @endif value="{{ old($formPrefix.'due_date', $assignment?->due_date?->format('Y-m-d')) }}" class="form-control"></label>
            <label class="field"><span>Submission closes <small>Optional hard cutoff</small></span><input type="date" name="{{ $formPrefix }}available_until" @if(!$assignment) min="{{ now()->toDateString() }}" @endif value="{{ old($formPrefix.'available_until', $assignment?->available_until?->format('Y-m-d')) }}" class="form-control"></label>
            <label class="field"><span>Maximum points</span><input type="number" name="{{ $formPrefix }}points_possible" step="0.01" min="0.01" max="100000" value="{{ old($formPrefix.'points_possible', $assignment?->points_possible ?? 100) }}" class="form-control" required></label>
        </div>
    </section>

    <section class="form-section">
        <h2>Submission settings</h2>
        <div class="form-grid assignment-form-grid">
            <label class="field"><span>Submission format</span><select name="{{ $formPrefix }}submission_type" class="form-select" required><option value="both" @selected(old($formPrefix.'submission_type', $assignment?->submission_type ?? 'both') === 'both')>Online text or file</option><option value="text" @selected(old($formPrefix.'submission_type', $assignment?->submission_type) === 'text')>Online text only</option><option value="file" @selected(old($formPrefix.'submission_type', $assignment?->submission_type) === 'file')>File upload only</option></select></label>
            <label class="field"><span>Visibility</span><select name="{{ $formPrefix }}status" class="form-select"><option value="draft" @selected(old($formPrefix.'status', $assignment?->status ?? 'draft') === 'draft')>Draft</option><option value="published" @selected(old($formPrefix.'status', $assignment?->status) === 'published')>Published</option><option value="closed" @selected(old($formPrefix.'status', $assignment?->status) === 'closed')>Closed</option></select></label>
            <label class="check-field"><input type="checkbox" name="{{ $formPrefix }}allow_late" value="1" class="form-check-input" @checked(old($formPrefix.'allow_late', $assignment?->allow_late ?? true))><span>Accept late submissions</span></label>
        </div>
    </section>

    <div class="assignment-form-actions"><a href="{{ $assignment ? route('teacher.assignment.show', [$course, $assignment]) : route('teacher.course', $course) }}" class="text-action">Cancel</a><button class="btn btn-primary">{{ $assignment ? 'Save changes' : 'Create assignment' }}</button></div>
</form>
@endsection
