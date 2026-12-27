@extends('layouts.base')
@php($user = auth()->user())
@section('body')
<header class="masthead">
    <a class="brand" href="/">Creator video desk</a>
    <nav aria-label="Main">
        @foreach (['review' => ['Review', ['admin']], 'videos' => ['Videos', ['admin']], 'creators' => ['Creators', ['admin']], 'meta' => ['Meta team', ['admin', 'meta']], 'pay' => ['Pay', ['admin', 'pay']]] as $name => [$label, $roles])
            @if (in_array($user->role, $roles, true))
                <a href="{{ route($name) }}" @if (request()->routeIs($name, "$name.*")) aria-current="page" @endif>{{ $label }}</a>
            @endif
        @endforeach
    </nav>
    <form class="who" method="post" action="{{ route('logout') }}">
        @csrf
        <span>{{ $user->name }}</span>
        <button class="link">Sign out</button>
    </form>
</header>
@if (config('desk.demo'))
    <div class="demo">
        <span>Demo with made-up data. Today is <b>{{ app(\App\Services\Clock::class)->now()->format('l j F Y') }}</b>.</span>
        @if ($user->role === 'admin')
            <form method="post" action="{{ route('demo.skip') }}" data-busy="Running a week…">@csrf<button class="link">Skip ahead one week</button></form>
            <form method="post" action="{{ route('demo.reset') }}" data-busy="Starting over…" data-confirm="Start over? Everything you did in this demo is erased.">@csrf<button class="link">Start over</button></form>
        @endif
    </div>
@endif
<main>
    @include('partials.flash')
    @yield('content')
</main>
@endsection
