@extends('layouts.app', ['title' => 'Review'])
@section('content')
<div class="head">
    <h1>Top 20% creators</h1>
    @if ($weekStarts->isNotEmpty())
        <form method="get" class="inline">
            <label>Videos posted <select name="week" data-autosubmit>
                @foreach ($weekStarts as $start)
                    <option value="{{ $start }}" @selected($start === $weekStart)>{{ week_label($start) }}</option>
                @endforeach
            </select></label>
            <noscript><button class="btn">Show</button></noscript>
        </form>
    @endif
</div>

@if (! $weekStart)
    <p class="blank">No videos yet. Open a creator and use their send link to add the first one.</p>
@else
    <ol class="steps">
        @foreach ($steps as $step)
            <li><a href="{{ route('videos', array_filter(['week' => $step['stage'] === 'failed' ? null : $weekStart, 'stage' => $step['stage']])) }}">
                <span>{{ $step['label'] }}</span>
                <b>{{ is_int($step['value']) ? number_format($step['value']) : $step['value'] }}</b>
                @if ($step['note'] ?? null)<small>{{ $step['note'] }}</small>@endif
            </a></li>
        @endforeach
    </ol>

    @if (! $week)
        <div class="blank">
            <h2>Not ranked yet</h2>
            <p>Every video gets {{ config('desk.measure_hours') }} hours on the channel before it is judged. This week is ranked on {{ $opensAt->format('l j F') }}. {{ number_format($waitingFor) }} {{ str('video')->plural($waitingFor) }} still collecting numbers.</p>
        </div>
    @else
        <div class="tabs">
            @foreach (['open' => 'To decide', 'yes' => 'Yes', 'no' => 'No', 'all' => 'All'] as $key => $label)
                <a href="{{ route('review', ['week' => $weekStart, 'show' => $key]) }}" @if ($show === $key) aria-current="true" @endif>{{ $label }} <span>{{ $counts[$key] }}</span></a>
            @endforeach
        </div>

        @if (! $current)
            <div class="blank">
                @if ($show === 'open')
                    <h2>All decided</h2>
                    <p>You said yes to {{ $counts['yes'] }} and no to {{ $counts['no'] }} from this week.</p>
                @else
                    <p>Nothing here for this week.</p>
                @endif
            </div>
        @else
            <div class="review">
                <section class="stage" aria-label="Selected video">
                    <div>@include('partials.player', ['video' => $current, 'loop' => true])</div>
                    <div class="facts">
                        <p class="rank">Number {{ $current->rank }} of {{ number_format($week->video_count) }}</p>
                        <h2>{{ $current->creator->name }}</h2>
                        <p class="title"><a href="{{ route('videos.show', $current) }}">{{ $current->title }}</a></p>
                        @include('partials.score', ['video' => $current])

                        @if (! $current->decision)
                            <form method="post" action="{{ route('videos.decide', $current) }}" class="decide">
                                @csrf
                                <button class="btn primary big" name="answer" value="yes" data-key="y">Yes, run ads</button>
                                <button class="btn big" name="answer" value="no" data-key="n">No</button>
                            </form>
                            <p class="hint">Yes sends it to the Meta team and adds {{ money($current->creator->fee_cents) }} to what we owe {{ $current->creator->name }}. <span class="keys">Keys: <kbd>Y</kbd> <kbd>N</kbd> <kbd>↑</kbd> <kbd>↓</kbd></span></p>
                        @else
                            <p class="decided"><b>{{ $current->decision === 'yes' ? 'Yes' : 'No' }}</b> from {{ $current->decider?->name }}, {{ $current->decided_at->format('j M') }}.
                                @if ($current->decision === 'yes')
                                    {{ ['new' => 'Waiting for the Meta team.', 'running' => 'Ads are running.', 'done' => 'Ads have ended.'][$current->handoff->status] }}
                                    {{ money($current->payout->amount_cents) }} {{ $current->payout->payment_id ? 'paid' : 'owed' }}.
                                @endif
                            </p>
                            @if ($current->decision === 'no' || ($current->handoff->status === 'new' && ! $current->payout->payment_id))
                                <form method="post" action="{{ route('videos.undo', $current) }}">@csrf @method('delete')<button class="btn">Undo</button></form>
                            @endif
                        @endif
                    </div>
                </section>
                <section class="list" aria-label="Creators">
                    @foreach ($groups as $videos)
                        <div class="creator">
                            <h3>{{ $videos->first()->creator->name }} @if ($videos->count() > 1)<span>{{ $videos->count() }} videos</span>@endif</h3>
                            @foreach ($videos as $video)
                                <a href="{{ route('review', array_filter(['week' => $weekStart, 'show' => $show === 'open' ? null : $show, 'video' => $video->id])) }}" @if ($video->is($current)) aria-current="true" @endif>
                                    <span class="n">{{ $video->rank }}</span>
                                    <span class="t">{{ $video->title }}</span>
                                    <span class="s">{{ $video->decision ? ucfirst($video->decision) : \Illuminate\Support\Number::abbreviate($video->views, maxPrecision: 1) }}</span>
                                </a>
                            @endforeach
                        </div>
                    @endforeach
                </section>
            </div>
        @endif
    @endif
@endif
@endsection
