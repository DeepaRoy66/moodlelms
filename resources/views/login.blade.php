@extends('layouts.app')
@section('title', 'Login')
@section('content')
<div class="row justify-content-center">
    <div class="col-md-5">
        <h3 class="text-center fw-bold mb-3" style="color:#0b2a6b">🎓 {{ \App\Models\Setting::get('site_name', 'Moodle Based LMS') }}</h3>
        <div class="card shadow-sm"><div class="card-body">
            <h5 class="mb-3">Login</h5>
            <form method="POST" action="{{ route('login') }}">
                @csrf
                <div class="mb-3"><label class="form-label">Email / Username</label>
                    <input name="login" value="{{ old('login') }}" class="form-control" required autofocus></div>
                <div class="mb-3"><label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" required></div>
                <div class="form-check mb-3"><input type="checkbox" name="remember" class="form-check-input" id="rem"><label for="rem" class="form-check-label">Remember me</label></div>
                <button class="btn btn-primary w-100">Login</button>
            </form>
        </div></div>
    </div>
</div>
@endsection
