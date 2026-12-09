@extends('layouts.app')
@section('title', 'Reports')
@section('content')
<h4>Reports</h4>
@if($totals)
<div class="row g-3 mb-4">
    @foreach(['super_admin' => 'Super Admins', 'admin' => 'Admins', 'teacher' => 'Teachers', 'student' => 'Students'] as $k => $label)
        <div class="col-6 col-md-3"><div class="card text-center shadow-sm"><div class="card-body"><div class="fs-3 fw-bold">{{ $totals[$k] ?? 0 }}</div>{{ $label }}</div></div></div>
    @endforeach
</div>
@endif
<table class="table table-striped bg-white">
    <thead><tr><th>Course</th><th>Teachers</th><th>Students</th><th>Assignments</th><th>Submissions</th><th>Attendance %</th><th>Avg Marks %</th></tr></thead>
    <tbody>
    @forelse($rows as $r)
        <tr><td>{{ $r['title'] }}</td><td>{{ $r['teachers'] }}</td><td>{{ $r['students'] }}</td><td>{{ $r['assignments'] }}</td><td>{{ $r['submissions'] }}</td><td>{{ $r['attendance'] }}%</td><td>{{ $r['avg'] }}%</td></tr>
    @empty<tr><td colspan="7" class="text-muted">No data.</td></tr>@endforelse
    </tbody>
</table>
@endsection
