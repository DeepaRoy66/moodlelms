<section class="tab-pane fade" id="assignments" role="tabpanel" aria-labelledby="assignments-tab" tabindex="0">
    <div class="section-heading"><div><h2>Assignments & grading</h2><p>Set clear requirements, control submission windows, and return scored work with feedback.</p></div></div>
    <details class="assignment-create" @if($errors->has('title') || $errors->has('description') || $errors->has('due_date') || $errors->has('available_from') || $errors->has('available_until') || $errors->has('points_possible') || $errors->has('submission_type') || $errors->has('max_attempts') || $errors->has('attachment') || $errors->has('status')) open @endif>
        <summary><span>Create assignment</span><small>Add instructions, dates, submission rules, and points</small></summary>
        <form method="POST" action="{{ route('teacher.assignment', $course) }}" enctype="multipart/form-data" class="form-panel assignment-editor">
        @csrf
        <p class="editor-note">Students see published assignments in their course. Drafts remain private to teachers.</p>
        <div class="form-grid assignment-create-grid">
            <label class="field field-wide"><span>Title</span><input name="title" class="form-control" maxlength="255" value="{{ old('title') }}" placeholder="e.g. Research project: urban water systems" required></label>
            <label class="field field-wide"><span>Instructions <small>Include the task, expected format, and marking guidance</small></span><textarea name="description" class="form-control" rows="5" maxlength="50000" placeholder="Describe the learning task and what students need to submit.">{{ old('description') }}</textarea></label>
            <label class="field"><span>Opens on <small>Optional</small></span><input type="date" name="available_from" value="{{ old('available_from') }}" class="form-control"></label>
            <label class="field"><span>Due date <small>Optional</small></span><input type="date" name="due_date" min="{{ now()->toDateString() }}" value="{{ old('due_date') }}" class="form-control"></label>
            <label class="field"><span>Submission closes <small>Optional hard cutoff</small></span><input type="date" name="available_until" min="{{ now()->toDateString() }}" value="{{ old('available_until') }}" class="form-control"></label>
            <label class="field"><span>Maximum points</span><input type="number" name="points_possible" step="0.01" min="0.01" max="100000" value="{{ old('points_possible', 100) }}" class="form-control" required></label>
            <label class="field"><span>Submission format</span><select name="submission_type" class="form-select" required><option value="both" @selected(old('submission_type', 'both') === 'both')>Online text or file</option><option value="text" @selected(old('submission_type') === 'text')>Online text only</option><option value="file" @selected(old('submission_type') === 'file')>File upload only</option></select></label>
            <label class="field"><span>Allowed attempts</span><select name="max_attempts" class="form-select">@foreach(range(1, 10) as $attempt)<option value="{{ $attempt }}" @selected((int) old('max_attempts', 2) === $attempt)>{{ $attempt }} {{ $attempt === 1 ? 'attempt' : 'attempts' }}</option>@endforeach</select></label>
            <label class="field"><span>Assignment handout <small>Optional · 20 MB max</small></span><input type="file" name="attachment" class="form-control"></label>
            <label class="field"><span>Visibility</span><select name="status" class="form-select"><option value="draft" @selected(old('status', 'draft') === 'draft')>Draft · only teachers can see it</option><option value="published" @selected(old('status') === 'published')>Published · visible to students</option><option value="closed" @selected(old('status') === 'closed')>Closed · stop new submissions</option></select></label>
            <label class="check-field"><input type="checkbox" name="allow_late" value="1" class="form-check-input" @checked(old('allow_late', true))><span>Accept late submissions until the submission close date</span></label>
        </div>
        <div class="form-actions"><button class="btn btn-primary">Create assignment</button></div>
        </form>
    </details>

    <div class="assignment-list">
        @forelse($assignments as $assignment)
            @php
                $submitted = $assignment->submissions->count();
                $awaitingGrade = $assignment->submissions->whereNull('graded_at')->count();
                $missing = max(0, $students->count() - $submitted);
            @endphp
            <article class="assignment-panel">
                <div class="assignment-header"><div><div class="assignment-title-line"><h3>{{ $assignment->title }}</h3><span class="state-pill {{ $assignment->status === 'published' ? 'state-complete' : ($assignment->status === 'closed' ? 'state-late' : 'state-pending') }}">{{ ucfirst($assignment->status) }}</span></div><p>{{ $assignment->due_date ? 'Due '.$assignment->due_date->format('M j, Y') : 'No due date' }} <span>·</span> {{ $assignment->points_possible + 0 }} points <span>·</span> {{ $assignment->submission_type === 'both' ? 'Text or file' : ($assignment->submission_type === 'text' ? 'Online text' : 'File upload') }}</p></div><div class="assignment-counts"><span><strong>{{ $submitted }}</strong> submitted</span><span><strong>{{ $awaitingGrade }}</strong> to grade</span><span><strong>{{ $missing }}</strong> missing</span></div></div>
                @if($assignment->available_from || $assignment->available_until)<p class="assignment-window">Available {{ $assignment->available_from?->format('M j, Y') ?? 'now' }} through {{ $assignment->available_until?->format('M j, Y') ?? 'until closed' }}</p>@endif
                @if($assignment->description)<details class="assignment-instructions"><summary>View instructions</summary><p class="assignment-description">{{ $assignment->description }}</p></details>@endif
                @if($assignment->attachment_path)<p class="assignment-attachment"><a href="{{ route('assignments.download', $assignment) }}">Download handout: {{ $assignment->attachment_name }}</a></p>@endif
                <details class="submission-details" @if($assignment->submissions->contains(fn ($item) => $errors->has('grade_'.$item->id) || $errors->has('feedback_'.$item->id))) open @endif><summary>Open student submission register</summary>
                    <div class="submission-register">
                        @forelse($students as $student)
                            @php $submission = $assignment->submissions->firstWhere('user_id', $student->id); @endphp
                            <div class="submission-row {{ $submission ? '' : 'submission-row-missing' }}">
                                <div class="submission-student"><strong>{{ $student->name }}</strong><span>{{ $student->email }}</span>@if($submission)<span>Attempt {{ $submission->attempt_count }} of {{ $assignment->max_attempts }} · {{ optional($submission->submitted_at)->format('M j, Y g:i A') }} @if($assignment->due_date && $submission->submitted_at?->toDateString() > $assignment->due_date->toDateString()) <b class="late-label">Late</b>@endif</span>@else<span class="missing-label">No submission received</span>@endif</div>
                                <div class="submission-answer">@if($submission?->answer)<p>{{ $submission->answer }}</p>@endif @if($submission?->file_path)<a href="{{ route('submissions.download', $submission) }}">Download {{ $submission->file_name ?: 'submission file' }}</a>@endif @if($submission && $submission->attempts->count() > 1)<details class="attempt-history"><summary>View {{ $submission->attempts->count() }} attempts</summary>@foreach($submission->attempts as $attempt)<div class="attempt-history-item"><strong>Attempt {{ $attempt->attempt_number }}</strong><span>{{ $attempt->submitted_at->format('M j, Y g:i A') }}</span>@if($attempt->file_path)<a href="{{ route('submissions.attempts.download', [$submission, $attempt]) }}">{{ $attempt->file_name ?: 'Download file' }}</a>@endif @if($attempt->answer)<p>{{ $attempt->answer }}</p>@endif</div>@endforeach</details>@endif</div>
                                @if($submission)
                                    <form method="POST" action="{{ route('teacher.submissions.grade', $submission) }}" class="grading-form">@csrf
                                        <label class="field"><span>Score <small>out of {{ $assignment->points_possible + 0 }}</small></span><input type="number" name="grade_{{ $submission->id }}" step="0.01" min="0" max="{{ $assignment->points_possible }}" value="{{ old('grade_'.$submission->id, $submission->grade) }}" class="form-control" required></label>
                                        <label class="field feedback-field"><span>Feedback for student</span><textarea name="feedback_{{ $submission->id }}" class="form-control" rows="3" maxlength="10000" placeholder="Explain strengths and next steps.">{{ old('feedback_'.$submission->id, $submission->feedback) }}</textarea></label>
                                        <div class="form-actions"><button class="btn btn-outline-primary">{{ $submission->graded_at ? 'Update returned grade' : 'Save and return grade' }}</button>@if($submission->graded_at)<span class="graded-note">Returned {{ $submission->graded_at->format('M j, Y') }}</span>@endif</div>
                                    </form>
                                @else
                                    <div class="submission-empty-state">Awaiting student work</div>
                                @endif
                            </div>
                        @empty
                            <div class="empty-state compact"><h3>No students enrolled</h3><p>Enroll students in this course to receive submissions.</p></div>
                        @endforelse
                    </div>
                </details>
                @php $editPrefix = 'edit_'.$assignment->id.'_'; @endphp
                <details class="assignment-edit" @if($errors->has($editPrefix.'title') || $errors->has($editPrefix.'description') || $errors->has($editPrefix.'due_date') || $errors->has($editPrefix.'available_from') || $errors->has($editPrefix.'available_until') || $errors->has($editPrefix.'points_possible') || $errors->has($editPrefix.'submission_type') || $errors->has($editPrefix.'max_attempts') || $errors->has($editPrefix.'attachment') || $errors->has($editPrefix.'status')) open @endif><summary>Edit assignment settings</summary>
                    <form method="POST" action="{{ route('teacher.assignment.update', [$course, $assignment]) }}" enctype="multipart/form-data" class="assignment-edit-form">@csrf @method('PUT')
                        <div class="form-grid assignment-create-grid">
                            <label class="field field-wide"><span>Title</span><input name="{{ $editPrefix }}title" class="form-control" maxlength="255" value="{{ old($editPrefix.'title', $assignment->title) }}" required></label>
                            <label class="field field-wide"><span>Instructions</span><textarea name="{{ $editPrefix }}description" class="form-control" rows="4" maxlength="50000">{{ old($editPrefix.'description', $assignment->description) }}</textarea></label>
                            <label class="field"><span>Opens on</span><input type="date" name="{{ $editPrefix }}available_from" value="{{ old($editPrefix.'available_from', $assignment->available_from?->format('Y-m-d')) }}" class="form-control"></label>
                            <label class="field"><span>Due date</span><input type="date" name="{{ $editPrefix }}due_date" value="{{ old($editPrefix.'due_date', $assignment->due_date?->format('Y-m-d')) }}" class="form-control"></label>
                            <label class="field"><span>Submission closes</span><input type="date" name="{{ $editPrefix }}available_until" value="{{ old($editPrefix.'available_until', $assignment->available_until?->format('Y-m-d')) }}" class="form-control"></label>
                            <label class="field"><span>Maximum points</span><input type="number" name="{{ $editPrefix }}points_possible" step="0.01" min="0.01" max="100000" value="{{ old($editPrefix.'points_possible', $assignment->points_possible + 0) }}" class="form-control" required></label>
                            <label class="field"><span>Submission format</span><select name="{{ $editPrefix }}submission_type" class="form-select"><option value="both" @selected(old($editPrefix.'submission_type', $assignment->submission_type) === 'both')>Online text or file</option><option value="text" @selected(old($editPrefix.'submission_type', $assignment->submission_type) === 'text')>Online text only</option><option value="file" @selected(old($editPrefix.'submission_type', $assignment->submission_type) === 'file')>File upload only</option></select></label>
                            <label class="field"><span>Allowed attempts</span><select name="{{ $editPrefix }}max_attempts" class="form-select">@foreach(range(1, 10) as $attempt)<option value="{{ $attempt }}" @selected((int) old($editPrefix.'max_attempts', $assignment->max_attempts) === $attempt)>{{ $attempt }} {{ $attempt === 1 ? 'attempt' : 'attempts' }}</option>@endforeach</select></label>
                            <label class="field"><span>Replace handout <small>Optional · 20 MB max</small></span><input type="file" name="{{ $editPrefix }}attachment" class="form-control">@if($assignment->attachment_path)<small>Current: {{ $assignment->attachment_name }}</small><span class="check-field"><input type="checkbox" name="{{ $editPrefix }}remove_attachment" value="1" class="form-check-input"><span>Remove current handout</span></span>@endif</label>
                            <label class="field"><span>Visibility</span><select name="{{ $editPrefix }}status" class="form-select"><option value="draft" @selected(old($editPrefix.'status', $assignment->status) === 'draft')>Draft</option><option value="published" @selected(old($editPrefix.'status', $assignment->status) === 'published')>Published</option><option value="closed" @selected(old($editPrefix.'status', $assignment->status) === 'closed')>Closed</option></select></label>
                            <label class="check-field"><input type="checkbox" name="{{ $editPrefix }}allow_late" value="1" class="form-check-input" @checked(old($editPrefix.'allow_late', $assignment->allow_late))><span>Accept late submissions until the close date</span></label>
                        </div>
                        <div class="form-actions"><button class="btn btn-outline-primary">Save assignment changes</button></div>
                    </form>
                </details>
            </article>
        @empty
            <div class="empty-state"><h3>No assignments yet</h3><p>Create an assignment above to collect and grade student work.</p></div>
        @endforelse
    </div>
</section>
