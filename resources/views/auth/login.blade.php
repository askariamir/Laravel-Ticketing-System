@extends('layouts.app')
@section('title', 'Log in')
@section('content')
    <form class="fields" method="post" action="{{ route('login.store') }}">
        @csrf
        <label for="email">Email</label>
        <input id="email" name="email" type="email" autocomplete="email" value="{{ old('email') }}" required>
        <label for="password">Password</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required>
        <label><input type="checkbox" name="remember" value="1" @checked(old('remember'))> Remember me</label>
        <button>Log in</button>
    </form>
@endsection
