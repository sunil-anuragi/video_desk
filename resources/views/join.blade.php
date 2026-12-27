@extends('layouts.base', ['title' => 'Creators', 'bodyClass' => 'narrow'])
@section('body')
<main>
    <h1>Create your creator account</h1>
    <p class="lead">Then send your videos. The best 20% each week go forward to be picked for ads.</p>
    @include('partials.flash')
    <form method="post" action="{{ route('join') }}" class="stack card">
        @csrf
        <label>Your name <input name="name" value="{{ old('name') }}" maxlength="80" autocomplete="name" required></label>
        <label>Email <input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required></label>
        <label>Password <input type="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required><small>At least 8 characters</small></label>
        <label>Where should we pay you? <input name="pay_to" value="{{ old('pay_to') }}" maxlength="120" placeholder="Bank account"><small>You can leave this empty for now</small></label>
        <button class="btn primary big">Create account</button>
    </form>
    <h2>Already have an account?</h2>
    <form method="post" action="{{ route('join.login') }}" class="stack card">
        @csrf
        <label>Email <input type="email" name="login_email" value="{{ old('login_email') }}" autocomplete="username" required></label>
        <label>Password <input type="password" name="login_password" autocomplete="current-password" required></label>
        <button class="btn">Sign in</button>
    </form>
    <p><a href="{{ route('login') }}">Back to the start page</a></p>
</main>
@endsection
