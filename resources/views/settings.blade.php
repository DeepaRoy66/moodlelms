@extends('layouts.app')
@section('title', 'System Settings')
@section('content')
<h4>System Settings</h4>
<div class="card" style="max-width:520px"><div class="card-body">
    <form method="POST" action="{{ route('settings.save') }}">
        @csrf
        <div class="mb-3"><label class="form-label">Site name</label><input name="site_name" value="{{ old('site_name', $site_name) }}" class="form-control" required></div>
        <div class="mb-3"><label class="form-label">Support email</label><input name="support_email" value="{{ old('support_email', $support_email) }}" class="form-control"></div>
        <button class="btn btn-primary">Save</button>
    </form>
</div></div>
@endsection
