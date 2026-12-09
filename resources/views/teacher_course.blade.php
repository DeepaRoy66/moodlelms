@extends('layouts.app')
@section('title', $course->title)
@section('content')
<div class="course-heading">
    <div>
        <a class="back-link" href="{{ route('dashboard') }}">My courses</a>
        <h1>{{ $course->title }}</h1>
        <p>{{ $course->code }}@if($course->description) <span aria-hidden="true">·</span> {{ $course->description }}@endif</p>
    </div>
    <div class="course-heading-meta"><span class="status-dot"></span> Teaching course</div>
</div>

<ul class="nav nav-tabs course-tabs" role="tablist" aria-label="Course management">
    @foreach(['materials' => 'Materials', 'assignments' => 'Assignments & grading', 'attendance' => 'Attendance', 'marks' => 'Marks'] as $id => $label)
        <li class="nav-item" role="presentation"><button class="nav-link {{ $loop->first ? 'active' : '' }}" id="{{ $id }}-tab" data-bs-toggle="tab" data-bs-target="#{{ $id }}" type="button" role="tab" aria-controls="{{ $id }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">{{ $label }}</button></li>
    @endforeach
</ul>

<div class="tab-content course-tab-content">
    <section class="tab-pane fade show active" id="materials" role="tabpanel" aria-labelledby="materials-tab" tabindex="0">
        <div class="section-heading"><div><h2>Learning materials</h2><p>Share course notes, readings, and external resources.</p></div></div>
        <form method="POST" action="{{ route('teacher.material', $course) }}" enctype="multipart/form-data" class="form-panel">
            @csrf
            <div class="form-grid form-grid-material">
                <label class="field"><span>Resource title</span><input name="title" class="form-control" maxlength="255" value="{{ old('title') }}" placeholder="e.g. Week 1 lecture notes" required></label>
                <label class="field"><span>File <small>PDF, slides, or other course file · 20 MB max</small></span><input type="file" name="file" class="form-control" aria-describedby="material-file-hint"><small id="material-file-hint">Optional when you provide a link.</small></label>
                <label class="field"><span>External link <small>Use a complete https:// address</small></span><input type="url" name="link" class="form-control" maxlength="2048" value="{{ old('link') }}" placeholder="https://"></label>
            </div>
            <div class="form-actions"><button class="btn btn-primary">Publish material</button></div>
        </form>
        <div class="resource-list">
            @forelse($materials as $material)
                <article class="resource-row"><div class="resource-copy"><h3>{{ $material->title }}</h3><p>Added {{ $material->created_at->format('M j, Y') }}</p></div><div class="resource-links">@if($material->file_path)<a href="{{ route('materials.download', $material) }}">Download file</a>@endif @if($material->link)<a href="{{ $material->link }}" target="_blank" rel="noopener">Open link</a>@endif</div></article>
            @empty
                <div class="empty-state"><h3>No learning materials yet</h3><p>Publish the first resource above. Enrolled students will see it in this course.</p></div>
            @endforelse
        </div>
    </section>

    @include('teacher_assignments')
    <section class="tab-pane fade" id="attendance" role="tabpanel" aria-labelledby="attendance-tab" tabindex="0">
        <div class="section-heading"><div><h2>Attendance</h2><p>Choose a date, mark each enrolled student, then save the register.</p></div></div>
        <form method="GET" action="{{ route('teacher.course', $course) }}" class="date-picker"><label for="attendance-date">Attendance date</label><input id="attendance-date" type="date" name="date" value="{{ $date }}" max="{{ now()->toDateString() }}" class="form-control"><button class="btn btn-outline-primary">Load date</button></form>
        <form method="POST" action="{{ route('teacher.attendance', $course) }}">@csrf
            <input type="hidden" name="date" value="{{ $date }}">
            <div class="table-responsive"><table class="table data-table align-middle"><thead><tr><th scope="col">Student</th><th scope="col">Attendance</th></tr></thead><tbody>
                @forelse($students as $student)
                    <tr><td><strong>{{ $student->name }}</strong><small>{{ $student->email }}</small></td><td><label class="attendance-control"><input type="checkbox" name="present[]" value="{{ $student->id }}" class="form-check-input" {{ ($attendance[$student->id] ?? false) ? 'checked' : '' }}><span>Present</span></label></td></tr>
                @empty<tr><td colspan="2"><div class="empty-state compact"><h3>No students enrolled</h3><p>Students added to this course will appear here.</p></div></td></tr>@endforelse
            </tbody></table></div>
            @if($students->isNotEmpty())<p class="muted-copy">Checked students will be marked present. Unchecked students will be marked absent.</p><div class="form-actions"><button class="btn btn-primary">Save attendance for {{ \Illuminate\Support\Carbon::parse($date)->format('M j, Y') }}</button></div>@endif
        </form>
    </section>

    <section class="tab-pane fade" id="marks" role="tabpanel" aria-labelledby="marks-tab" tabindex="0">
        <div class="section-heading"><div><h2>Course marks</h2><p>Record a result for an enrolled student. Grades cannot exceed the maximum score.</p></div></div>
        <form method="POST" action="{{ route('teacher.marks', $course) }}" class="form-panel">@csrf
            <div class="form-grid form-grid-marks">
                <label class="field"><span>Student</span><select name="user_id" class="form-select" required><option value="">Choose a student</option>@foreach($students as $student)<option value="{{ $student->id }}" @selected(old('user_id') == $student->id)>{{ $student->name }}</option>@endforeach</select></label>
                <label class="field"><span>Assessment</span><input name="title" class="form-control" maxlength="255" value="{{ old('title') }}" placeholder="Exam or assignment" required></label>
                <label class="field"><span>Score</span><input type="number" step="0.01" min="0" max="100000" name="marks" value="{{ old('marks') }}" class="form-control" required></label>
                <label class="field"><span>Maximum score</span><input type="number" step="0.01" min="0.01" max="100000" name="out_of" value="{{ old('out_of', 100) }}" class="form-control" required></label>
            </div>
            <div class="form-actions"><button class="btn btn-primary">Record mark</button></div>
        </form>
        <div class="table-responsive"><table class="table data-table align-middle"><thead><tr><th scope="col">Student</th><th scope="col">Assessment</th><th scope="col">Result</th><th scope="col">Recorded</th></tr></thead><tbody>
            @forelse($marks as $mark)<tr><td>{{ $mark->user->name }}</td><td>{{ $mark->title }}</td><td><strong>{{ $mark->marks + 0 }} / {{ $mark->out_of + 0 }}</strong></td><td>{{ $mark->created_at->format('M j, Y') }}</td></tr>
            @empty<tr><td colspan="4"><div class="empty-state compact"><h3>No marks recorded</h3><p>Results you record will appear here.</p></div></td></tr>@endforelse
        </tbody></table></div>
    </section>
</div>
@endsection
