@extends('layouts.app')
@section('title', auth()->user()->roleLabel().' Dashboard')
@section('content')
@php
    $role = auth()->user()->role;
    $features = [
        'super_admin' => ['Create Admin' => 'users.index', 'Manage Courses' => 'courses.index', 'Manage Users' => 'users.index', 'View Reports' => 'reports', 'System Settings' => 'settings.index'],
        'admin' => ['Enroll Teacher' => 'enroll.index', 'Enroll Student' => 'enroll.index', 'Manage Courses' => 'courses.index', 'View Reports' => 'reports'],
        'teacher' => ['View course reports' => 'reports'],
        'student' => ['View notifications' => 'notices'],
    ][$role];
@endphp

@if(in_array($role, ['teacher', 'student']))
    <div class="dashboard-heading"><div><h1>{{ $role === 'teacher' ? 'Teaching dashboard' : 'Learning dashboard' }}</h1><p>{{ $role === 'teacher' ? 'Manage your courses, coursework, attendance, and student results.' : 'Continue your coursework and keep track of what is happening in your courses.' }}</p></div></div>
    <div class="section-heading course-list-heading"><div><h2>My courses</h2><p>{{ $courses->count() }} course{{ $courses->count() === 1 ? '' : 's' }} assigned to you</p></div></div>
    @forelse($courses as $course)
        <article class="course-list-row"><div class="course-list-copy"><span class="course-code">{{ $course->code }}</span><h3>{{ $course->title }}</h3>@if($course->description)<p>{{ $course->description }}</p>@endif</div><div class="course-list-stats"><span>{{ $course->materials_count }} resources</span><span>{{ $course->assignments_count }} assignments</span>@if($role === 'teacher')<span>{{ $course->students_count }} students</span>@endif</div><a class="btn btn-primary" href="{{ route($role.'.course', $course) }}">{{ $role === 'teacher' ? 'Manage course' : 'Open course' }}</a></article>
    @empty
        <div class="empty-state"><h3>No courses assigned yet</h3><p>{{ $role === 'teacher' ? 'Ask an administrator to enroll you in a course. Your teaching workspace will appear here.' : 'Ask your school administrator to enroll you in a course. Your learning materials and assignments will appear here.' }}</p></div>
    @endforelse
@else
    <div class="dashboard-heading"><div><h1>{{ auth()->user()->roleLabel() }} dashboard</h1><p>Manage the learning platform and access your common tasks.</p></div></div>
    <div class="admin-action-list">
        @foreach($features as $label => $routeName)
            <a href="{{ route($routeName) }}">{{ $label }}</a>
        @endforeach
    </div>
    <div class="section-heading course-list-heading"><div><h2>All courses</h2><p>Browse courses and current enrollment.</p></div></div>
    <div class="table-responsive"><table class="table data-table align-middle"><thead><tr><th scope="col">Course</th><th scope="col">Code</th><th scope="col">Enrolled users</th></tr></thead><tbody>
        @forelse($courses as $course)<tr><td>{{ $course->title }}</td><td>{{ $course->code }}</td><td>{{ $course->users_count }}</td></tr>@empty<tr><td colspan="3"><div class="empty-state compact"><h3>No courses created</h3><p>Create a course before enrolling teachers and students.</p></div></td></tr>@endforelse
    </tbody></table></div>
@endif
@endsection
