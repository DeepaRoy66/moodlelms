@extends('layouts.app')
@section('title', $course->title)
@section('content')
<div class="course-heading">
    <div><a class="back-link" href="{{ route('dashboard') }}">My courses</a><h1>{{ $course->title }}</h1><p>{{ $course->code }}@if($course->description) <span aria-hidden="true">·</span> {{ $course->description }}@endif</p></div>
    <div class="course-heading-meta">Student course</div>
</div>

<ul class="nav nav-tabs course-tabs" role="tablist" aria-label="Course sections">
    @foreach(['overview' => 'Overview', 'materials' => 'Materials', 'assignments' => 'Assignments', 'grades' => 'Grades', 'attendance' => 'Attendance'] as $id => $label)
        <li class="nav-item" role="presentation"><button class="nav-link {{ $loop->first ? 'active' : '' }}" id="{{ $id }}-tab" data-bs-toggle="tab" data-bs-target="#{{ $id }}" type="button" role="tab" aria-controls="{{ $id }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">{{ $label }}</button></li>
    @endforeach
</ul>

<div class="tab-content course-tab-content">
    <section class="tab-pane fade show active" id="overview" role="tabpanel" aria-labelledby="overview-tab" tabindex="0">
        <div class="section-heading"><div><h2>Course overview</h2><p>See what needs attention and continue your coursework.</p></div></div>
        @php $pending = $assignments->filter(fn ($assignment) => $assignment->status === 'published' && !isset($mine[$assignment->id])); @endphp
        @if($pending->isNotEmpty())
            <div class="notice-panel"><div><h3>{{ $pending->count() }} assignment{{ $pending->count() === 1 ? '' : 's' }} to submit</h3><p>Open Assignments to review the instructions and submit your work.</p></div><button class="btn btn-outline-primary" type="button" data-bs-toggle="tab" data-bs-target="#assignments">View assignments</button></div>
        @else
            <div class="notice-panel"><div><h3>You’re up to date</h3><p>All current assignments have a submission. Check back for new course work.</p></div></div>
        @endif
        <h2 class="subsection-title">Latest learning materials</h2>
        <div class="resource-list">
            @forelse($materials->take(3) as $material)<article class="resource-row"><div class="resource-copy"><h3>{{ $material->title }}</h3><p>Added {{ $material->created_at->format('M j, Y') }}</p></div><div class="resource-links">@if($material->file_path)<a href="{{ route('materials.download', $material) }}">Download file</a>@endif @if($material->link)<a href="{{ $material->link }}" target="_blank" rel="noopener">Open link</a>@endif</div></article>
            @empty<div class="empty-state"><h3>No learning materials yet</h3><p>Your teacher’s resources will appear here.</p></div>@endforelse
        </div>
    </section>

    <section class="tab-pane fade" id="materials" role="tabpanel" aria-labelledby="materials-tab" tabindex="0">
        <div class="section-heading"><div><h2>Learning materials</h2><p>Course notes and resources shared by your teacher.</p></div></div>
        <div class="resource-list">
            @forelse($materials as $material)<article class="resource-row"><div class="resource-copy"><h3>{{ $material->title }}</h3><p>Added {{ $material->created_at->format('M j, Y') }}</p></div><div class="resource-links">@if($material->file_path)<a href="{{ route('materials.download', $material) }}">Download file</a>@endif @if($material->link)<a href="{{ $material->link }}" target="_blank" rel="noopener">Open link</a>@endif</div></article>
            @empty<div class="empty-state"><h3>No learning materials yet</h3><p>New course resources will be listed here.</p></div>@endforelse
        </div>
    </section>

    @include('student_assignments')
    <section class="tab-pane fade" id="grades" role="tabpanel" aria-labelledby="grades-tab" tabindex="0">
        <div class="section-heading"><div><h2>Grades</h2><p>Results from course assessments and returned assignment submissions.</p></div></div>
        <div class="table-responsive"><table class="table data-table align-middle"><thead><tr><th scope="col">Assessment</th><th scope="col">Result</th><th scope="col">Recorded</th></tr></thead><tbody>
            @forelse($marks as $mark)<tr><td>{{ $mark->title }}</td><td><strong>{{ $mark->marks + 0 }} / {{ $mark->out_of + 0 }}</strong></td><td>{{ $mark->created_at->format('M j, Y') }}</td></tr>
            @empty<tr><td colspan="3"><div class="empty-state compact"><h3>No marks available</h3><p>Your teacher’s recorded marks will appear here.</p></div></td></tr>@endforelse
        </tbody></table></div>
        <h2 class="subsection-title">Assignment feedback</h2>
        <div class="assignment-list">@php $graded = $assignments->filter(fn ($assignment) => isset($mine[$assignment->id]) && $mine[$assignment->id]->graded_at); @endphp
            @forelse($graded as $assignment)@php $submission = $mine[$assignment->id]; @endphp<div class="feedback-panel"><strong>{{ $assignment->title }}: {{ $submission->grade + 0 }} / {{ $submission->grade_out_of + 0 }}</strong>@if($submission->feedback)<p>{{ $submission->feedback }}</p>@endif<span>Returned {{ $submission->graded_at->format('M j, Y') }}</span></div>
            @empty<p class="muted-copy">Returned assignment grades will appear here.</p>@endforelse
        </div>
    </section>

    <section class="tab-pane fade" id="attendance" role="tabpanel" aria-labelledby="attendance-tab" tabindex="0">
        <div class="section-heading"><div><h2>Attendance</h2><p>Your recorded presence for this course.</p></div><div class="attendance-total"><strong>{{ $attPercent }}%</strong><span>Attendance</span></div></div>
        <div class="table-responsive"><table class="table data-table align-middle"><thead><tr><th scope="col">Date</th><th scope="col">Status</th></tr></thead><tbody>
            @forelse($attendance as $record)<tr><td>{{ $record->date->format('M j, Y') }}</td><td><span class="state-pill {{ $record->present ? 'state-complete' : 'state-absent' }}">{{ $record->present ? 'Present' : 'Absent' }}</span></td>
            @empty<tr><td colspan="2"><div class="empty-state compact"><h3>No attendance recorded</h3><p>Your attendance history will appear here.</p></div></td></tr>@endforelse
        </tbody></table></div>
    </section>
</div>
@endsection
