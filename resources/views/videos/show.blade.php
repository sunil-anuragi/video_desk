@extends('layouts.app', ['title' => $video->title])
@php
    $steps = [
        ['Came in', $video->received_at, 'From '.$video->creator->name],
        ['Posted on the dumping channel', $video->posted_at, $video->post_status === 'failed' ? 'Failed. '.$video->post_error : ($video->external_id ?? 'Waiting')],
        ['Ranked', $week?->locked_at, $video->rank ? "Number {$video->rank} of ".number_format($week->video_count).($video->is_top ? ', in the top 20%' : ', below the top 20%') : ($opensAt ? 'On '.$opensAt->format('l j F') : null)],
    ];
    if (! $video->rank || $video->is_top) {
        $steps[] = ['Decided', $video->decided_at, $video->decision ? ucfirst($video->decision).', by '.$video->decider?->name : null];
    }
    if ($video->decision !== 'no' && (! $video->rank || $video->is_top)) {
        $steps[] = ['Ads started', $video->handoff?->started_at, $video->handoff?->campaign ?? ($video->handoff ? 'With the Meta team' : null)];
        $steps[] = ['Creator paid', $video->payout?->payment?->paid_at, $video->payout ? money($video->payout->amount_cents).($video->payout->payment ? ', '.$video->payout->payment->reference : ' owed') : null];
    }
@endphp
@section('content')
<div class="detail">
    <div>@include('partials.player')</div>
    <div>
        <h1>{{ $video->title }}</h1>
        <p class="lead"><a href="{{ route('creators.show', $video->creator) }}">{{ $video->creator->name }}</a> @include('partials.stage')</p>

        <ol class="line">
            @foreach ($steps as [$label, $at, $note])
                <li class="{{ $at ? 'done' : '' }}"><b>{{ $label }}</b> @if ($at)<time>{{ $at->format('D j M, H:i') }}</time>@endif @if ($note)<span>{{ $note }}</span>@endif</li>
            @endforeach
        </ol>
        @if ($video->post_status === 'failed')
            <form method="post" action="{{ route('videos.retry', $video) }}">@csrf<button class="btn primary">Post it again</button></form>
        @endif
        @if ($video->is_top && ! $video->decision)
            <a class="btn primary" href="{{ route('review', ['week' => $video->week_start, 'video' => $video->id]) }}">Decide on this video</a>
        @endif

        @if ($video->rank)
            <h2>Score {{ number_format($video->score, 1) }}</h2>
            @include('partials.score')
        @elseif ($video->post_status === 'posted')
            <h2>Numbers so far</h2>
            <p>@if ($video->views === null) None yet. @else {{ number_format($video->views) }} views, {{ $video->hold_rate }}% watched to the end, {{ number_format($video->engagements) }} likes, comments and shares{{ $video->metrics_manual ? ', entered by hand' : '' }}. @endif</p>
            <details @if ($errors->any()) open @endif>
                <summary>Enter numbers by hand</summary>
                <form method="post" action="{{ route('videos.numbers', $video) }}" class="row">
                    @csrf @method('put')
                    <label>Views <input type="number" name="views" min="0" required value="{{ old('views', $video->views) }}"></label>
                    <label>Watched to the end, % <input type="number" name="hold_rate" min="0" max="100" step="0.01" required value="{{ old('hold_rate', $video->hold_rate) }}"></label>
                    <label>Likes, comments, shares <input type="number" name="engagements" min="0" required value="{{ old('engagements', $video->engagements) }}"></label>
                    <button class="btn">Save numbers</button>
                </form>
                <p class="hint">Use this when the channel is down or wrong. These replace the channel’s numbers for this video.</p>
            </details>
        @endif

        @if ($video->activity->isNotEmpty())
            <h2>Who did what</h2>
            <ul class="log">
                @foreach ($video->activity->sortBy('id') as $entry)
                    <li><time>{{ $entry->at->format('j M, H:i') }}</time> {{ $entry->user?->name }}: {{ $entry->what }}</li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
@endsection
