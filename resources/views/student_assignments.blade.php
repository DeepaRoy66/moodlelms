<section class="tab-pane fade" id="assignments" role="tabpanel" aria-labelledby="assignments-tab" tabindex="0">
    <div class="section-heading"><div><h2>Assignments</h2><p>Open an assignment to read the instructions or submit your work.</p></div></div>
    <div class="assignment-list student-assignment-list">
        @forelse($assignments as $assignment)
            @php
                $submission = $mine[$assignment->id] ?? null;
                $today = now()->toDateString();
                $notOpen = $assignment->available_from && $today < $assignment->available_from->toDateString();
                $windowClosed = $assignment->available_until && $today > $assignment->available_until->toDateString();
                $isLate = $assignment->due_date && $today > $assignment->due_date->toDateString();
            @endphp
            <article class="student-assignment-row">
                <div class="student-assignment-list-main">
                    <div class="assignment-title-line"><h3>{{ $assignment->title }}</h3>
                        @if($assignment->status === 'closed')<span class="state-pill state-late">Closed</span>
                        @elseif($notOpen)<span class="state-pill state-pending">Upcoming</span>
                        @elseif($submission?->graded_at)<span class="state-pill state-complete">Graded</span>
                        @elseif($submission)<span class="state-pill state-complete">Submitted</span>
                        @elseif($isLate)<span class="state-pill state-late">{{ $assignment->allow_late && !$windowClosed ? 'Late accepted' : 'Past due' }}</span>
                        @else<span class="state-pill state-pending">Open</span>@endif
                    </div>
                    <p>{{ $assignment->due_date ? 'Due '.$assignment->due_date->format('M j, Y') : 'No due date' }} <span>·</span> {{ $assignment->points_possible + 0 }} points</p>
                </div>
                <a href="{{ route('student.assignment.show', $assignment) }}" class="btn btn-outline-primary">{{ $submission ? 'View work' : 'Open assignment' }}</a>
            </article>
        @empty
            <div class="empty-state"><h3>No assignments available</h3><p>Your teacher’s published coursework will appear here.</p></div>
        @endforelse
    </div>
</section>
