@extends('layouts.app', ['title' => 'Pay'])
@section('content')
<div class="head"><h1>{{ $show === 'owed' ? money($owedTotal).' owed to '.$owed->count().' '.str('creator')->plural($owed->count()) : money($paidTotal).' paid so far' }}</h1>
    @if ($show === 'owed' && $owed->isNotEmpty())<a class="btn" href="{{ route('pay.export') }}">Download bank list (CSV)</a>@endif
</div>
<div class="tabs">
    <a href="{{ route('pay') }}" @if ($show === 'owed') aria-current="true" @endif>Owed <span>{{ $owed->count() }}</span></a>
    <a href="{{ route('pay', ['show' => 'paid']) }}" @if ($show === 'paid') aria-current="true" @endif>Paid <span>{{ $payments->total() }}</span></a>
</div>
@if ($show === 'owed')
    @if ($owed->isEmpty())
        <p class="blank">Nobody is owed anything. Creators appear here when one of their videos gets a yes.</p>
    @else
        <form method="post" data-pay data-symbol="{{ config('desk.currency_symbol') }}" data-confirm="Mark these as paid? Only do this after the bank transfer. It cannot be undone here.">
            @csrf
            <div class="paybar">
                <span data-pay-total>Tick the creators you have paid.</span>
                <input name="reference" placeholder="Bank reference" aria-label="Bank reference" maxlength="80" value="{{ old('reference') }}" required>
                <button class="btn primary">Mark as paid</button>
            </div>
            <div class="scroll"><table>
                <thead><tr><th class="tick"><input type="checkbox" data-pay-all aria-label="Tick everyone"></th><th>Creator</th><th>Pay to</th><th>Owed since</th><th class="r">Videos</th><th class="r">Amount</th></tr></thead>
                <tbody>
                @foreach ($owed as $row)
                    <tr>
                        <td class="tick"><input type="checkbox" name="payouts[]" value="{{ $row->ids }}" data-cents="{{ $row->amount }}" aria-label="{{ $row->creator->name }}" @disabled(! $row->creator->pay_to)></td>
                        <td><a href="{{ route('creators.show', $row->creator) }}">{{ $row->creator->name }}</a></td>
                        <td>@if ($row->creator->pay_to){{ $row->creator->pay_to }}@else<a class="warn" href="{{ route('creators.show', $row->creator) }}">Add payment details</a>@endif</td>
                        <td>{{ $row->since->format('j M') }}</td>
                        <td class="r">{{ $row->videos }}</td>
                        <td class="r">{{ money($row->amount) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
        </form>
    @endif
@elseif ($payments->isEmpty())
    <p class="blank">No payments yet.</p>
@else
    <div class="scroll"><table>
        <thead><tr><th>Creator</th><th>Paid</th><th>Reference</th><th>Sent to</th><th class="r">Videos</th><th class="r">Amount</th></tr></thead>
        <tbody>@foreach ($payments as $payment)
            <tr><td><a href="{{ route('creators.show', $payment->creator) }}">{{ $payment->creator->name }}</a></td><td>{{ $payment->paid_at->format('j M Y') }}</td><td>{{ $payment->reference }}</td><td>{{ $payment->pay_to }}</td><td class="r">{{ $payment->payouts_count }}</td><td class="r">{{ money($payment->amount_cents) }}</td></tr>
        @endforeach</tbody>
    </table></div>
    {{ $payments->links('partials.pager') }}
@endif
@endsection
