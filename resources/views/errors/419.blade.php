@extends('layouts.base', ['title' => 'This page sat open too long', 'bodyClass' => 'narrow'])
@section('body')<main><h1>This page sat open too long</h1><p class="lead">Go back, reload it and try again.</p>@auth<a class="btn" href="/">Go to my page</a>@endauth</main>@endsection
