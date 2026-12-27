@extends('layouts.base', ['title' => 'Send a video', 'bodyClass' => 'narrow'])
@section('body')
<main>
    <h1>Hi {{ str($creator->name)->before(' ') }}, send us a video</h1>
    <p class="lead">You have sent {{ $thisWeek }} this week.</p>
    @include('partials.flash')
    <form method="post" enctype="multipart/form-data" class="stack card" data-busy="Sending…" data-max-mb="{{ config('desk.max_upload_mb') }}">
        @csrf
        <label>What is it called? <input name="title" value="{{ old('title') }}" maxlength="120" required></label>
        <label>Video file <input type="file" name="file" accept="video/mp4,video/quicktime,video/webm"><small>MP4, MOV or WebM, up to {{ config('desk.max_upload_mb') }} MB</small></label>
        <label>Or a link to it <input type="url" name="link" value="{{ old('link') }}" placeholder="https://"></label>
        <button class="btn primary big">Send video</button>
    </form>
    @if ($videos->isNotEmpty())
        <h2>Your latest videos</h2>
        <ul class="mine">
            @foreach ($videos as $video)
                <li><span><a href="{{ $video->file_path ? route('send.file', [$creator->send_token, $video->id]) : ($video->link_url ?? $video->playUrl()) }}" target="_blank" rel="noopener noreferrer">{{ $video->title }}</a></span> <time>{{ $video->received_at->format('j M') }}</time>
                    <b>{{ ['yes' => 'Selected, '.money($video->payout?->amount_cents ?? 0).' coming', 'paid' => 'Paid '.money($video->payout?->amount_cents ?? 0), 'top' => 'In the top 20%', 'no' => 'Not selected', 'below' => 'Not selected'][$video->stage()] ?? 'Received' }}</b></li>
            @endforeach
        </ul>
    @endif
    <p><a href="{{ route('login') }}">Back to the start page</a></p>
</main>
@endsection
