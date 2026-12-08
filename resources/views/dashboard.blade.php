@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
    @if (session('created_ticket_id'))
        <p role="status">Ticket #{{ session('created_ticket_id') }} created.
            <a href="{{ route('tickets.attachment', session('created_ticket_id')) }}">Download attachment</a>
        </p>
    @endif
    <dl>
        <dt>Name</dt><dd>{{ auth()->user()->name }}</dd>
        <dt>Role</dt><dd>{{ str(auth()->user()->role->value)->replace('_', ' ')->title() }}</dd>
    </dl>
@endsection
