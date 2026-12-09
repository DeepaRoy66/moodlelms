@extends('layouts.app')
@section('title', 'Courses')
@section('content')
<h4>Manage Courses</h4>
<div class="card mb-4"><div class="card-body">
    <form method="POST" action="{{ route('courses.store') }}" class="row g-2">
        @csrf
        <div class="col-md-4"><input name="title" class="form-control" placeholder="Course title" required></div>
        <div class="col-md-2"><input name="code" class="form-control" placeholder="Code (CS101)" required></div>
        <div class="col-md-4"><input name="description" class="form-control" placeholder="Description"></div>
        <div class="col-md-2"><button class="btn btn-primary w-100">Create Course</button></div>
    </form>
</div></div>
<table class="table table-striped bg-white">
    <thead><tr><th>Title</th><th>Code</th><th>Members</th><th></th></tr></thead>
    <tbody>@foreach($courses as $c)
        <tr><td>{{ $c->title }}</td><td>{{ $c->code }}</td><td>{{ $c->users_count }}</td>
            <td><form method="POST" action="{{ route('courses.destroy', $c) }}" onsubmit="return confirm('Delete course and all its data?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr>
    @endforeach</tbody>
</table>
@endsection
