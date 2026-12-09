<section class="tab-pane fade" id="assignments" role="tabpanel" aria-labelledby="assignments-tab" tabindex="0">
    <div class="section-heading"><div><h2>Assignments</h2><p>Open an assignment to review the task or submit your work.</p></div></div>
    <div class="assignment-list student-assignment-list">
        @forelse($assignments as $assignment)
            @php
                $submission = $mine[$assignment->id] ?? null;
                $today = now()->toDateString();
                $notOpen = $assignment->available_from && $today < $assignment->available_from->toDateString();
                $windowClosed = $assignment->available_until && $today > $assignment->available_until->toDateString();
                $isLate = $assignment->due_date && $today > $assignment->due_date->toDateString();
                $attemptsUsed = $submission?->attempt_count ?? 0;
                $attemptsLeft = max(0, $assignment->max_attempts - $attemptsUsed);
                $canSubmit = $assignment->status === 'published' && !$notOpen && !$windowClosed && $attemptsLeft > 0 && (!$isLate || $assignment->allow_late);
            @endphp
            <article class="student-assignment-item">
                <details class="student-assignment-details" @if($errors->has('assignment') || $errors->has('answer_'.$assignment->id) || $errors->has('file_'.$assignment->id)) open @endif>
                    <summary class="student-assignment-summary">
                        <span class="student-assignment-main"><strong>{{ $assignment->title }}</strong><span>{{ $assignment->due_date ? 'Due '.$assignment->due_date->format('M j, Y') : 'No due date' }} · {{ $assignment->points_possible + 0 }} points</span></span>
                        @if($assignment->status === 'closed')<span class="state-pill state-late">Closed</span>
                        @elseif($notOpen)<span class="state-pill state-pending">Opens {{ $assignment->available_from->format('M j') }}</span>
                        @elseif($submission?->graded_at)<span class="state-pill state-complete">Graded</span>
                        @elseif($submission)<span class="state-pill state-complete">Submitted</span>
                        @elseif($isLate)<span class="state-pill state-late">{{ $assignment->allow_late && !$windowClosed ? 'Late accepted' : 'Past due' }}</span>
                        @else<span class="state-pill state-pending">Open</span>@endif
                    </summary>
                    <div class="student-assignment-content">
                        @if($assignment->available_from || $assignment->available_until)<p class="assignment-window">Available {{ $assignment->available_from?->format('M j, Y') ?? 'now' }} through {{ $assignment->available_until?->format('M j, Y') ?? 'until closed' }}</p>@endif
                        @if($assignment->description)<div class="assignment-description">{{ $assignment->description }}</div>@endif
                        <div class="assignment-requirements"><span>{{ $assignment->submission_type === 'text' ? 'Online text' : ($assignment->submission_type === 'file' ? 'File upload' : 'Online text or file') }}</span><span>{{ $assignment->allow_late ? 'Late work accepted' : 'Late work not accepted' }}</span>@if($assignment->attachment_path)<a href="{{ route('assignments.download', $assignment) }}">Download handout: {{ $assignment->attachment_name }}</a>@endif</div>

                        @if($submission)
                            <div class="submission-receipt"><div class="receipt-heading"><strong>Attempt {{ $submission->attempt_count }} of {{ $assignment->max_attempts }}</strong><span>{{ optional($submission->submitted_at)->format('M j, Y · g:i A') }}</span></div>
                                @if($submission->submitted_at && $assignment->due_date && $submission->submitted_at->toDateString() > $assignment->due_date->toDateString())<span class="late-label">Submitted late</span>@endif
                                @if($submission->answer)<p>{{ $submission->answer }}</p>@endif
                                @if($submission->file_path)<a href="{{ route('submissions.download', $submission) }}">Download {{ $submission->file_name ?: 'your submitted file' }}</a>@endif
                                @if($submission->attempts->count() > 1)<details class="attempt-history"><summary>View submission history ({{ $submission->attempts->count() }} attempts)</summary>@foreach($submission->attempts as $attempt)<div class="attempt-history-item"><strong>Attempt {{ $attempt->attempt_number }}</strong><span>{{ $attempt->submitted_at->format('M j, Y · g:i A') }}</span>@if($attempt->file_path)<a href="{{ route('submissions.attempts.download', [$submission, $attempt]) }}">{{ $attempt->file_name ?: 'Download submitted file' }}</a>@endif @if($attempt->answer)<p>{{ $attempt->answer }}</p>@endif</div>@endforeach</details>@endif
                            </div>
                            @if($submission->graded_at)<div class="feedback-panel"><strong>Grade: {{ $submission->grade + 0 }} / {{ $submission->grade_out_of + 0 }}</strong>@if($submission->feedback)<p>{{ $submission->feedback }}</p>@endif<span>Returned {{ $submission->graded_at->format('M j, Y') }}</span></div>@else<p class="grading-status">Waiting for teacher review</p>@endif
                        @endif

                        @if($canSubmit)
                            <form method="POST" action="{{ route('student.submit', $assignment) }}" enctype="multipart/form-data" class="submission-form">@csrf
                                @if($assignment->submission_type !== 'file')<label class="field field-wide"><span>Your response @if($assignment->submission_type === 'text')<small>Required</small>@else<small>Optional if you attach a file</small>@endif</span><textarea name="answer_{{ $assignment->id }}" class="form-control" rows="5" maxlength="50000" @if($assignment->submission_type === 'text') required @endif placeholder="Write your response here">{{ old('answer_'.$assignment->id, $submission?->answer) }}</textarea></label>@endif
                                @if($assignment->submission_type !== 'text')<label class="field submission-file-field"><span>File upload <small>{{ $assignment->submission_type === 'file' ? 'Required' : 'Optional if you write a response' }} · 20 MB max</small></span><input type="file" name="file_{{ $assignment->id }}" class="form-control" @if($assignment->submission_type === 'file') required @endif></label>@endif
                                <div class="submission-form-footer"><button class="btn btn-primary">{{ $submission ? 'Submit another attempt' : 'Submit assignment' }}</button></div>
                            </form>
                        @elseif(!$submission && $notOpen)
                            <p class="assignment-lock-message">This assignment opens on {{ $assignment->available_from->format('M j, Y') }}.</p>
                        @elseif(!$submission && ($windowClosed || ($isLate && !$assignment->allow_late) || $assignment->status === 'closed'))
                            <p class="assignment-lock-message">The submission window is closed. Contact your teacher if you need an extension.</p>
                        @elseif($submission && $assignment->status !== 'published')
                            <p class="assignment-lock-message">This assignment is no longer accepting attempts. Your submitted work is available above.</p>
                        @elseif($submission && $attemptsLeft === 0)
                            <p class="assignment-lock-message">All allowed attempts have been used.</p>
                        @endif
                    </div>
                </details>
            </article>
        @empty
            <div class="empty-state"><h3>No assignments available</h3><p>Your teacher’s published coursework will appear here.</p></div>
        @endforelse
    </div>
</section>
