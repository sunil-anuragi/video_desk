@extends('layouts.base', ['title' => 'We could not find that page', 'bodyClass' => 'narrow'])
@section('body')<main><h1>We could not find that page</h1><p class="lead">The link may be old. If it was your send link, ask the desk for a new one.</p>@auth<a class="btn" href="/">Go to my page</a>@endauth</main>@endsection
