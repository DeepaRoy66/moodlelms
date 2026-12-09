@extends('layouts.app')
@section('title', 'Users')
@section('content')
<h4>Manage Users</h4>
<div class="card mb-4"><div class="card-body">
    <form method="POST" action="{{ route('users.store') }}" class="row g-2">
        @csrf
        <div class="col-md-2"><input name="name" class="form-control" placeholder="Full name" required></div>
        <div class="col-md-2"><input name="username" class="form-control" placeholder="Username" required></div>
        <div class="col-md-3"><input type="email" name="email" class="form-control" placeholder="Email" required></div>
        <div class="col-md-2"><input type="password" name="password" class="form-control" placeholder="Password" required></div>
        <div class="col-md-2"><select name="role" class="form-select">@foreach($roles as $r)<option value="{{ $r }}">{{ ucfirst($r) }}</option>@endforeach</select></div>
        <div class="col-md-1"><button class="btn btn-primary w-100">Add</button></div>
    </form>
</div></div>
<table class="table table-striped bg-white">
    <thead><tr><th>Name</th><th>Username</th><th>Email</th><th>Role</th><th></th></tr></thead>
    <tbody>
    @foreach($users as $u)
        <tr><td>{{ $u->name }}</td><td>{{ $u->username }}</td><td>{{ $u->email }}</td><td>{{ $u->roleLabel() }}</td>
            <td>@if($u->id !== auth()->id() && $u->role !== 'super_admin' && !(auth()->user()->role === 'admin' && $u->role === 'admin'))
                <form method="POST" action="{{ route('users.destroy', $u) }}" onsubmit="return confirm('Delete this user?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form>
            @endif</td></tr>
    @endforeach
    </tbody>
</table>
@endsection
