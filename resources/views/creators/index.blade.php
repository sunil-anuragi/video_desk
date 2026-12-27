@extends('layouts.app', ['title' => 'Creators'])
@section('content')
<div class="head">
    <h1>Creators</h1>
    <form method="get" class="inline"><input type="search" name="q" value="{{ $q }}" placeholder="Name" aria-label="Name"><button class="btn">Search</button></form>
</div>
@if ($creators->isEmpty())
    <p class="blank">No creators match “{{ $q }}”. <a href="{{ route('creators') }}">Show all creators</a></p>
@else
    <div class="scroll"><table>
        <thead><tr><th>Creator</th><th class="r">Videos sent</th><th class="r">In top 20%</th><th class="r">Said yes</th><th class="r">Owed</th><th class="r">Paid so far</th></tr></thead>
        <tbody>
        @foreach ($creators as $creator)
            <tr>
                <td><a href="{{ route('creators.show', $creator) }}">{{ $creator->name }}</a></td>
                <td class="r">{{ $creator->videos_count }}</td>
                <td class="r">{{ $creator->top_count }} <small>{{ $creator->ranked_count ? round($creator->top_count / $creator->ranked_count * 100).'%' : '' }}</small></td>
                <td class="r">{{ $creator->yes_count }}</td>
                <td class="r">{{ $creator->owed_cents ? money((int) $creator->owed_cents) : '' }}</td>
                <td class="r">{{ $creator->paid_cents ? money((int) $creator->paid_cents) : '' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
    {{ $creators->links('partials.pager') }}
@endif
@endsection
