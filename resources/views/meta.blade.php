@extends('layouts.app', ['title' => 'Meta team'])
@section('content')
<div class="head"><h1>Videos to run ads on</h1></div>
<div class="tabs">
    @foreach (['new' => 'New', 'running' => 'Running', 'done' => 'Ended'] as $key => $label)
        <a href="{{ route('meta', ['show' => $key]) }}" @if ($show === $key) aria-current="true" @endif>{{ $label }} <span>{{ $counts[$key] ?? 0 }}</span></a>
    @endforeach
</div>
@if ($handoffs->isEmpty())
    <p class="blank">{{ ['new' => 'No new videos. They appear here as soon as someone says yes on Review.', 'running' => 'No ads are running.', 'done' => 'No ads have ended yet.'][$show] }}</p>
@else
    <ul class="ads">
        @foreach ($handoffs as $handoff)
            @php($video = $handoff->video)
            <li>
                @if ($video->posterUrl())<img src="{{ $video->posterUrl() }}" alt="" loading="lazy" width="90" height="160">@else<div class="noposter"></div>@endif
                <div>
                    <h2>{{ $video->title }}</h2>
                    <p>{{ $video->creator->name }}. {{ number_format($video->views) }} views, {{ number_format($video->hold_rate) }}% watched to the end.</p>
                    <p>@if ($show === 'new') Approved {{ $handoff->sent_at->format('j M') }} @else {{ $handoff->campaign }}, started {{ $handoff->started_at->format('j M') }}{{ $handoff->ended_at ? ', ended '.$handoff->ended_at->format('j M') : '' }} @endif
                       · <a href="{{ $video->playUrl() ?? $video->link_url }}" target="_blank" rel="noopener noreferrer">Watch</a>@if ($video->playUrl()) · <a href="{{ $video->playUrl() }}" download="{{ str($video->creator->name.' '.$video->title)->slug() }}{{ $video->file_path ? '.'.pathinfo($video->file_path, PATHINFO_EXTENSION) : '.mp4' }}">Download</a>@endif</p>
                    @if ($show === 'new')
                        <form method="post" action="{{ route('meta.start', $handoff) }}" class="inline">@csrf
                            <input name="campaign" placeholder="Campaign name" aria-label="Campaign name for {{ $video->title }}" maxlength="80" required><button class="btn primary">Ads started</button></form>
                    @elseif ($show === 'running')
                        <form method="post" action="{{ route('meta.end', $handoff) }}">@csrf<button class="btn">Ads ended</button></form>
                    @endif
                </div>
            </li>
        @endforeach
    </ul>
    {{ $handoffs->links('partials.pager') }}
@endif
@endsection
