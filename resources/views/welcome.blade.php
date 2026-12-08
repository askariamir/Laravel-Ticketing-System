@extends('layouts.app')
@section('title', 'Ticketing System')
@section('content')
    @auth
        <a href="{{ route('dashboard') }}">Open your dashboard</a>
    @else
        <p>Log in to your account or register to get started.</p>
    @endauth
@endsection
