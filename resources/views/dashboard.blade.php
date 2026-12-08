@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
    <dl>
        <dt>Name</dt><dd>{{ auth()->user()->name }}</dd>
        <dt>Role</dt><dd>{{ str(auth()->user()->role->value)->replace('_', ' ')->title() }}</dd>
    </dl>
@endsection
