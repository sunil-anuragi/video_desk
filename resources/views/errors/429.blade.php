@extends('layouts.base', ['title' => 'Too many tries', 'bodyClass' => 'narrow'])
@section('body')<main><h1>Too many tries</h1><p class="lead">Wait a minute, then try again.</p>@auth<a class="btn" href="/">Go to my page</a>@endauth</main>@endsection
