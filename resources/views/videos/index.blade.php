@extends('layouts.app', ['title' => 'Videos'])
@section('content')
<div class="head">
    <h1>Videos</h1>
    <form method="get" class="inline">
        <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Title or creator" aria-label="Title or creator">
        <select name="stage" aria-label="Stage" data-autosubmit>
            <option value="">Any stage</option>
            @foreach (\App\Models\Video::STAGES as $key => $label)<option value="{{ $key }}" @selected($filters['stage'] === $key)>{{ $label }}</option>@endforeach
        </select>
        <select name="week" aria-label="Week posted" data-autosubmit>
            <option value="">Any week</option>
            @foreach ($weekStarts as $start)<option value="{{ $start }}" @selected($filters['week'] === $start)>{{ week_label($start) }}</option>@endforeach
        </select>
        <button class="btn">Search</button>
    </form>
</div>
@if ($videos->isEmpty())
    <p class="blank">No videos match. <a href="{{ route('videos') }}">Show all videos</a></p>
@else
    <div class="scroll"><table>
        <thead><tr><th>Video</th><th>Creator</th><th>Came in</th><th class="r">Views</th><th class="r">Rank</th><th>Stage</th></tr></thead>
        <tbody>
        @foreach ($videos as $video)
            <tr>
                <td><a href="{{ route('videos.show', $video) }}">{{ $video->title }}</a></td>
                <td><a class="quiet" href="{{ route('creators.show', $video->creator) }}">{{ $video->creator->name }}</a></td>
                <td>{{ $video->received_at->format('j M') }}</td>
                <td class="r">{{ $video->views === null ? '' : number_format($video->views) }}</td>
                <td class="r">{{ $video->rank }}</td>
                <td>@include('partials.stage')
                    @if ($video->post_status === 'failed')
                        <form method="post" action="{{ route('videos.retry', $video) }}" class="inline">@csrf<button class="link">Try again</button></form>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
    {{ $videos->links('partials.pager') }}
@endif
@endsection
