@extends('layouts.app')
@section('title', $course->title)
@section('content')
<h4>{{ $course->title }} <small class="text-muted">({{ $course->code }})</small></h4>

<h5 class="mt-4">Learning Materials</h5>
<ul class="list-group mb-4">@forelse($materials as $m)
    <li class="list-group-item">{{ $m->title }}
        @if($m->file_path) - <a href="{{ asset('storage/'.$m->file_path) }}" target="_blank">Download</a>@endif
        @if($m->link) - <a href="{{ $m->link }}" target="_blank">Open link</a>@endif</li>
@empty<li class="list-group-item text-muted">No materials yet.</li>@endforelse</ul>

<h5>Assignments</h5>
@forelse($assignments as $a)
    @php $s = $mine[$a->id] ?? null; @endphp
    <div class="card mb-2"><div class="card-body">
        <b>{{ $a->title }}</b> <small class="text-muted">Due: {{ $a->due_date?->format('Y-m-d') ?? '-' }}</small>
        @if($s)<span class="badge bg-success">Submitted</span>@endif
        <p class="small mb-2">{{ $a->description }}</p>
        <form method="POST" action="{{ route('student.submit', $a) }}" enctype="multipart/form-data" class="row g-2">@csrf
            <div class="col-md-5"><input name="answer" value="{{ $s->answer ?? '' }}" class="form-control" placeholder="Your answer"></div>
            <div class="col-md-4"><input type="file" name="file" class="form-control"></div>
            <div class="col-md-3"><button class="btn btn-warning w-100">{{ $s ? 'Resubmit' : 'Submit Assignment' }}</button></div>
        </form>
    </div></div>
@empty<p class="text-muted">No assignments.</p>@endforelse

<h5 class="mt-4">Check Marks</h5>
<table class="table table-striped bg-white"><thead><tr><th>Title</th><th>Marks</th></tr></thead><tbody>
    @forelse($marks as $m)<tr><td>{{ $m->title }}</td><td>{{ $m->marks + 0 }} / {{ $m->out_of + 0 }}</td></tr>
    @empty<tr><td colspan="2" class="text-muted">No marks yet.</td></tr>@endforelse
</tbody></table>

<h5 class="mt-4">View Attendance <span class="badge bg-info text-dark">{{ $attPercent }}%</span></h5>
<table class="table table-sm bg-white"><thead><tr><th>Date</th><th>Status</th></tr></thead><tbody>
    @forelse($attendance as $a)<tr><td>{{ $a->date->format('Y-m-d') }}</td><td>{!! $a->present ? '<span class="text-success">Present</span>' : '<span class="text-danger">Absent</span>' !!}</td></tr>
    @empty<tr><td colspan="2" class="text-muted">No attendance recorded.</td></tr>@endforelse
</tbody></table>
@endsection
