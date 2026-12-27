@extends('layouts.base', ['title' => 'Sign in', 'bodyClass' => 'narrow'])
@section('body')
<main>
    <h1>Creator video desk</h1>
    <p class="lead">From the day a video comes in to the day its creator is paid.</p>
    @include('partials.flash')
    @if ($demoUsers->isNotEmpty())
        <form method="post" action="{{ route('login.demo') }}" class="people">
            @csrf
            @foreach ($demoUsers as $person)
                <button name="role" value="{{ $person->role }}">
                    <b>{{ ['admin' => 'Open the desk', 'meta' => 'Open as the Meta team', 'pay' => 'Open as the pay team'][$person->role] }}</b>
                    <span>{{ ['admin' => 'Sees everything and says yes or no.', 'meta' => 'Sees only approved videos.', 'pay' => 'Sees only who is owed money.'][$person->role] }}</span>
                </button>
            @endforeach
        </form>
    @endif
    <form method="get" action="{{ route('join') }}" class="people">
        <button>
            <b>I am a creator</b>
            <span>Create an account or sign in, then upload videos.</span>
        </button>
    </form>
    <details @if ($demoUsers->isEmpty() || $errors->any()) open @endif>
        <summary>Sign in with email</summary>
        <form method="post" action="{{ route('login') }}" class="stack">
            @csrf
            <label>Email <input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required></label>
            <label>Password <input type="password" name="password" autocomplete="current-password" required></label>
            <button class="btn primary">Sign in</button>
        </form>
    </details>
</main>
@endsection
