<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · Ticketing System</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<header>
    <nav aria-label="Main navigation">
        <a class="brand" href="{{ route('home') }}">Ticketing System</a>
        @auth
            <a href="{{ route('dashboard') }}">Dashboard</a>
            <a href="{{ route('tickets.index') }}">Tickets</a>
            @include('notifications.recent')
            @can('create', \App\Models\Ticket::class)
                <a href="{{ route('tickets.create') }}">Create ticket</a>
            @endcan
            <form method="post" action="{{ route('logout') }}">@csrf
                <button>Log out</button>
            </form>
        @else
            <a href="{{ route('login') }}">Log in</a>
            <a href="{{ route('register') }}">Register</a>
        @endauth
    </nav>
</header>
<main class="@yield('main-class')">
    <h1>@yield('title')</h1>
    @if ($errors->any())
        <ul class="errors" role="alert">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif
    @yield('content')
</main>
</body>
</html>
