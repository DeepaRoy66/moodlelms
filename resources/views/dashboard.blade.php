@extends('layouts.app')
@section('content')
@php
    $role = auth()->user()->role;
    $features = [
        'super_admin' => ['Create Admin' => 'users.index', 'Manage Courses' => 'courses.index', 'Manage Users' => 'users.index', 'View Reports' => 'reports', 'System Settings' => 'settings.index'],
        'admin' => ['Enroll Teacher' => 'enroll.index', 'Enroll Student' => 'enroll.index', 'Manage Courses' => 'courses.index', 'View Reports' => 'reports'],
        'teacher' => ['View Reports' => 'reports'],
        'student' => ['Get Notifications' => 'notices'],
    ][$role];
    $color = ['super_admin' => 'primary', 'admin' => 'primary', 'teacher' => 'success', 'student' => 'warning'][$role];
@endphp
<h4 class="mb-3">{{ auth()->user()->roleLabel() }} Dashboard</h4>
<div class="row g-3 mb-4">
    @foreach($features as $label => $routeName)
        <div class="col-6 col-md-4 col-lg-3">
            <a href="{{ route($routeName) }}" class="card text-decoration-none h-100 border-{{ $color }} shadow-sm">
                <div class="card-body text-center fw-semibold">{{ $label }}</div>
            </a>
        </div>
    @endforeach
</div>

@if(in_array($role, ['teacher','student']))
    <h5>My Courses</h5>
    <div class="row g-3">
        @forelse($courses as $c)
            <div class="col-md-4"><div class="card shadow-sm h-100"><div class="card-body">
                <h6>{{ $c->title }} <small class="text-muted">({{ $c->code }})</small></h6>
                <p class="small text-muted">{{ $c->description }}</p>
                <a class="btn btn-sm btn-{{ $color }}" href="{{ route($role . '.course', $c) }}">
                    {{ $role === 'teacher' ? 'Open: Materials, Assignments, Attendance, Marks' : 'Open: Materials, Assignments, Marks, Attendance' }}
                </a>
            </div></div></div>
        @empty
            <p class="text-muted">You are not enrolled in any course yet.</p>
        @endforelse
    </div>
@else
    <h5>All Courses</h5>
    <ul class="list-group">
        @foreach($courses as $c)<li class="list-group-item d-flex justify-content-between">{{ $c->title }} ({{ $c->code }}) <span class="badge bg-secondary">{{ $c->users_count }} members</span></li>@endforeach
    </ul>
@endif
@endsection
