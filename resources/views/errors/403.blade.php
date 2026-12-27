@extends('layouts.base', ['title' => 'This page is not part of your job here', 'bodyClass' => 'narrow'])
@section('body')<main><h1>This page is not part of your job here</h1><p class="lead">Sign in as someone else, or go back to your own page.</p>@auth<a class="btn" href="/">Go to my page</a>@endauth</main>@endsection
