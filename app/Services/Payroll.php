<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Payment;
use App\Models\Payout;
use App\Models\User;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Records that money was sent. The app itself never moves money. */
class Payroll
{
    public function __construct(private Clock $clock) {}

    /**
     * Marks exactly the given payouts as paid, one payment per creator.
     *
     * @param  int[]  $payoutIds
     * @return Collection<int, Payment>
     */
    public function markPaid(array $payoutIds, string $reference, User $user): Collection
    {
        return DB::transaction(function () use ($payoutIds, $reference, $user) {
            $payouts = Payout::with('creator')->whereIn('id', $payoutIds)->whereNull('payment_id')->lockForUpdate()->get();

            if ($payouts->isEmpty() || $payouts->count() !== count(array_unique($payoutIds))) {
                throw new DomainException('This list changed since you opened it. Nothing was marked. Check it and try again.');
            }

            return $payouts->groupBy('creator_id')->map(function (Collection $group) use ($reference, $user) {
                $creator = $group->first()->creator;

                if (! $creator->pay_to) {
                    throw new DomainException("{$creator->name} has no payment details yet. Nothing was marked.");
                }

                $payment = Payment::create([
                    'creator_id' => $creator->id,
                    'amount_cents' => $group->sum('amount_cents'),
                    'pay_to' => $creator->pay_to,
                    'reference' => $reference,
                    'paid_by' => $user->id,
                    'paid_at' => $this->clock->now(),
                ]);
                Payout::whereIn('id', $group->pluck('id'))->update(['payment_id' => $payment->id]);

                foreach ($group as $payout) {
                    Activity::note($payout->video_id, $user, 'Marked '.money($payout->amount_cents)." as paid ($reference)");
                }

                return $payment;
            })->values();
        });
    }
}
