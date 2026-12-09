@extends('layouts.app')
@section('title', 'Notifications')
@section('content')
<h4>Notifications</h4>
<ul class="list-group">
    @forelse($notices as $n)
        <li class="list-group-item d-flex justify-content-between {{ $n->is_read ? '' : 'fw-bold' }}">{{ $n->message }}<small class="text-muted">{{ $n->created_at->diffForHumans() }}</small></li>
    @empty<li class="list-group-item text-muted">No notifications.</li>@endforelse
</ul>
@endsection
