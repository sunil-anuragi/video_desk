@extends('layouts.app', ['title' => $creator->name])
@php($isDesk = auth()->user()->role === 'admin')
@section('content')
<div class="head"><h1>{{ $creator->name }}</h1></div>
<div class="split">
    <section>
        <h2>Videos</h2>
        @if ($videos->isEmpty())<p>Nothing sent yet.</p>@else
        <div class="scroll"><table>
            <thead><tr><th>Video</th><th>Came in</th><th class="r">Rank</th><th>Stage</th></tr></thead>
            <tbody>
            @foreach ($videos as $video)
                <tr><td>@if ($isDesk)<a href="{{ route('videos.show', $video) }}">{{ $video->title }}</a>@else{{ $video->title }}@endif</td><td>{{ $video->received_at->format('j M') }}</td><td class="r">{{ $video->rank }}</td><td>@include('partials.stage')</td></tr>
            @endforeach
            </tbody>
        </table></div>@endif
        @if ($payments->isNotEmpty())
            <h2>Payments</h2>
            <div class="scroll"><table>
                <thead><tr><th>Paid</th><th>Reference</th><th>Sent to</th><th class="r">Videos</th><th class="r">Amount</th></tr></thead>
                <tbody>@foreach ($payments as $payment)
                    <tr><td>{{ $payment->paid_at->format('j M Y') }}</td><td>{{ $payment->reference }}</td><td>{{ $payment->pay_to }}</td><td class="r">{{ $payment->payouts_count }}</td><td class="r">{{ money($payment->amount_cents) }}</td></tr>
                @endforeach</tbody>
            </table></div>
        @endif
    </section>
    <aside>
        @if ($isDesk)
            <div class="card">
                <h2>Send link</h2>
                <p>{{ $creator->name }} uses this private page to send videos. No account needed.</p>
                <a class="btn primary" href="{{ route('send', $creator->send_token) }}" target="_blank">Open their send page</a>
                <button class="btn" type="button" data-copy="{{ route('send', $creator->send_token) }}">Copy link</button>
            </div>
        @endif
        <form class="card stack" method="post" action="{{ route('creators.update', $creator) }}">
            @csrf @method('put')
            <h2>Pay</h2>
            <p>{{ $owed ? money($owed).' owed now.' : 'Nothing owed now.' }}</p>
            <label>Pay to <input name="pay_to" value="{{ old('pay_to', $creator->pay_to) }}" placeholder="Bank account" maxlength="120"></label>
            <label>Fee for each selected video, {{ config('desk.currency_symbol') }} <input type="number" name="fee" min="1" step="0.01" value="{{ old('fee', $creator->fee_cents / 100) }}" required></label>
            <button class="btn">Save</button>
        </form>
    </aside>
</div>
@endsection
