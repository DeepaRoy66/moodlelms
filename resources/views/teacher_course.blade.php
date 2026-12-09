@extends('layouts.app')
@section('title', $course->title)
@section('content')
<h4>{{ $course->title }} <small class="text-muted">({{ $course->code }})</small></h4>
<ul class="nav nav-tabs mb-3">
    @foreach(['mat' => 'Learning Materials', 'asg' => 'Assignments', 'att' => 'Attendance', 'mrk' => 'Marks'] as $id => $label)
        <li class="nav-item"><button class="nav-link {{ $loop->first ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#{{ $id }}">{{ $label }}</button></li>
    @endforeach
</ul>
<div class="tab-content">

<div class="tab-pane fade show active" id="mat">
    <form method="POST" action="{{ route('teacher.material', $course) }}" enctype="multipart/form-data" class="row g-2 mb-3">@csrf
        <div class="col-md-3"><input name="title" class="form-control" placeholder="Title" required></div>
        <div class="col-md-3"><input type="file" name="file" class="form-control"></div>
        <div class="col-md-4"><input name="link" class="form-control" placeholder="or link (https://...)"></div>
        <div class="col-md-2"><button class="btn btn-success w-100">Upload</button></div>
    </form>
    <ul class="list-group">@forelse($materials as $m)
        <li class="list-group-item">{{ $m->title }}
            @if($m->file_path) - <a href="{{ asset('storage/'.$m->file_path) }}" target="_blank">file</a>@endif
            @if($m->link) - <a href="{{ $m->link }}" target="_blank">link</a>@endif</li>
    @empty<li class="list-group-item text-muted">Nothing uploaded.</li>@endforelse</ul>
</div>

<div class="tab-pane fade" id="asg">
    <form method="POST" action="{{ route('teacher.assignment', $course) }}" class="row g-2 mb-3">@csrf
        <div class="col-md-3"><input name="title" class="form-control" placeholder="Title" required></div>
        <div class="col-md-4"><input name="description" class="form-control" placeholder="Description"></div>
        <div class="col-md-3"><input type="date" name="due_date" class="form-control"></div>
        <div class="col-md-2"><button class="btn btn-success w-100">Create</button></div>
    </form>
    @forelse($assignments as $a)
        <div class="card mb-2"><div class="card-body">
            <b>{{ $a->title }}</b> <small class="text-muted">Due: {{ $a->due_date?->format('Y-m-d') ?? '-' }}</small>
            <p class="mb-1 small">{{ $a->description }}</p>
            <details><summary>{{ $a->submissions->count() }} submission(s)</summary>
                <ul class="mt-2">@foreach($a->submissions as $s)
                    <li>{{ $s->user->name }}: {{ \Illuminate\Support\Str::limit($s->answer, 80) }}
                        @if($s->file_path)<a href="{{ asset('storage/'.$s->file_path) }}" target="_blank">file</a>@endif</li>
                @endforeach</ul></details>
        </div></div>
    @empty<p class="text-muted">No assignments.</p>@endforelse
</div>

<div class="tab-pane fade" id="att">
    <form method="GET" class="row g-2 mb-3"><div class="col-auto"><input type="date" name="date" value="{{ $date }}" class="form-control"></div><div class="col-auto"><button class="btn btn-outline-secondary">Load date</button></div></form>
    <form method="POST" action="{{ route('teacher.attendance', $course) }}">@csrf
        <input type="hidden" name="date" value="{{ $date }}">
        <table class="table bg-white"><thead><tr><th>Student</th><th>Present</th></tr></thead><tbody>
        @forelse($students as $s)
            <tr><td>{{ $s->name }}</td><td><input type="checkbox" name="present[]" value="{{ $s->id }}" class="form-check-input" {{ ($attendance[$s->id] ?? true) ? 'checked' : '' }}></td></tr>
        @empty<tr><td colspan="2" class="text-muted">No students enrolled.</td></tr>@endforelse
        </tbody></table>
        <button class="btn btn-success">Save Attendance ({{ $date }})</button>
    </form>
</div>

<div class="tab-pane fade" id="mrk">
    <form method="POST" action="{{ route('teacher.marks', $course) }}" class="row g-2 mb-3">@csrf
        <div class="col-md-3"><select name="user_id" class="form-select" required><option value="">Student</option>@foreach($students as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
        <div class="col-md-3"><input name="title" class="form-control" placeholder="Exam / Assignment" required></div>
        <div class="col-md-2"><input type="number" step="0.01" name="marks" class="form-control" placeholder="Marks" required></div>
        <div class="col-md-2"><input type="number" step="0.01" name="out_of" value="100" class="form-control" required></div>
        <div class="col-md-2"><button class="btn btn-success w-100">Give Marks</button></div>
    </form>
    <table class="table table-striped bg-white"><thead><tr><th>Student</th><th>Title</th><th>Marks</th></tr></thead><tbody>
        @forelse($marks as $m)<tr><td>{{ $m->user->name }}</td><td>{{ $m->title }}</td><td>{{ $m->marks + 0 }} / {{ $m->out_of + 0 }}</td></tr>
        @empty<tr><td colspan="3" class="text-muted">No marks yet.</td></tr>@endforelse
    </tbody></table>
</div>
</div>
@endsection
