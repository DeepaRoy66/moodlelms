<section class="tab-pane fade" id="assignments" role="tabpanel" aria-labelledby="assignments-tab" tabindex="0">
    <div class="section-heading assignment-list-heading"><div><h2>Assignments</h2><p>Create coursework or review student work.</p></div><a href="{{ route('teacher.assignment.create', $course) }}" class="btn btn-primary">Create assignment</a></div>

    <div class="assignment-list">
        @forelse($assignments as $assignment)
            @php
                $submitted = $assignment->submissions->count();
                $awaitingGrade = $assignment->submissions->whereNull('graded_at')->count();
            @endphp
            <article class="assignment-list-row">
                <div class="assignment-list-main">
                    <div class="assignment-title-line"><h3>{{ $assignment->title }}</h3><span class="state-pill {{ $assignment->status === 'published' ? 'state-complete' : ($assignment->status === 'closed' ? 'state-late' : 'state-pending') }}">{{ ucfirst($assignment->status) }}</span></div>
                    <p>{{ $assignment->due_date ? 'Due '.$assignment->due_date->format('M j, Y') : 'No due date' }} <span>·</span> {{ $assignment->points_possible + 0 }} points <span>·</span> {{ $submitted }} submitted <span>·</span> {{ $awaitingGrade }} to review</p>
                </div>
                <div class="assignment-list-actions"><a href="{{ route('teacher.assignment.show', [$course, $assignment]) }}" class="btn btn-outline-primary">Review work</a><a href="{{ route('teacher.assignment.edit', [$course, $assignment]) }}" class="text-action">Edit</a></div>
            </article>
        @empty
            <div class="empty-state"><h3>No assignments yet</h3><p>Create the first assignment for this course.</p><a href="{{ route('teacher.assignment.create', $course) }}" class="btn btn-primary">Create assignment</a></div>
        @endforelse
    </div>
</section>
