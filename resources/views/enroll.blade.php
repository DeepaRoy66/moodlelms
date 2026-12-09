@extends('layouts.app')
@section('title', 'Enroll')
@section('content')
<h4>Enroll Teacher / Student</h4>
<div class="card mb-4"><div class="card-body">
    <form method="POST" action="{{ route('enroll.store') }}" class="row g-2">
        @csrf
        <div class="col-md-5"><select name="course_id" class="form-select" required>
            <option value="">Select course</option>@foreach($courses as $c)<option value="{{ $c->id }}">{{ $c->title }} ({{ $c->code }})</option>@endforeach</select></div>
        <div class="col-md-5"><select name="user_id" class="form-select" required>
            <option value="">Select teacher / student</option>@foreach($people as $p)<option value="{{ $p->id }}">{{ $p->name }} - {{ ucfirst($p->role) }}</option>@endforeach</select></div>
        <div class="col-md-2"><button class="btn btn-primary w-100">Enroll</button></div>
    </form>
</div></div>
@foreach($courses as $c)
    <div class="card mb-3"><div class="card-header fw-semibold">{{ $c->title }} ({{ $c->code }})</div>
        <ul class="list-group list-group-flush">
            @forelse($c->users as $u)
                <li class="list-group-item d-flex justify-content-between align-items-center">
                    <span>{{ $u->name }} <span class="badge bg-{{ $u->pivot->role === 'teacher' ? 'success' : 'warning text-dark' }}">{{ $u->pivot->role }}</span></span>
                    <form method="POST" action="{{ route('enroll.destroy', [$c, $u]) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Remove</button></form>
                </li>
            @empty<li class="list-group-item text-muted">No members yet.</li>@endforelse
        </ul></div>
@endforeach
@endsection
