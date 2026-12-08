@extends('layouts.app')
@section('title', 'Create account')
@section('content')
    <form class="fields" method="post" action="{{ route('register.store') }}">
        @csrf
        <label for="name">Name</label>
        <input id="name" name="name" type="text" autocomplete="name" value="{{ old('name') }}" required>
        <label for="email">Email</label>
        <input id="email" name="email" type="email" autocomplete="email" value="{{ old('email') }}" required>
        <label for="password">Password</label>
        <input id="password" name="password" type="password" autocomplete="new-password" required>
        <label for="password_confirmation">Confirm password</label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
        <small>Use at least 12 characters.</small>
        <button>Create account</button>
    </form>
@endsection
