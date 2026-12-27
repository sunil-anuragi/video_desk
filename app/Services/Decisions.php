<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\AdHandoff;
use App\Models\Payout;
use App\Models\User;
use App\Models\Video;
use DomainException;
use Illuminate\Support\Facades\DB;

/** Steps 6 and 7: one "Yes" hands the video to Meta and books the creator's pay. */
class Decisions
{
    public function __construct(private Clock $clock) {}

    public function yes(Video $video, User $user): Payout
    {
        // All three writes happen together or not at all.
        return DB::transaction(function () use ($video, $user) {
            $this->decide($video, $user, 'yes');

            AdHandoff::create(['video_id' => $video->id, 'status' => 'new', 'sent_at' => $this->clock->now()]);

            // The fee is copied, so changing a creator's rate later does not change old pay.
            $payout = Payout::create([
                'video_id' => $video->id,
                'creator_id' => $video->creator_id,
                'amount_cents' => $video->creator->fee_cents,
                'owed_at' => $this->clock->now(),
            ]);
            Activity::note($video->id, $user, 'Said yes. Sent to Meta team, '.money($payout->amount_cents).' owed to creator');

            return $payout;
        });
    }

    public function no(Video $video, User $user): void
    {
        DB::transaction(function () use ($video, $user) {
            $this->decide($video, $user, 'no');
            Activity::note($video->id, $user, 'Said no');
        });
    }

    /** Possible until the ads start or the creator is paid. */
    public function undo(Video $video, User $user): void
    {
        DB::transaction(function () use ($video, $user) {
            $was = $video->decision;

            if (! $was || Video::whereKey($video->id)->where('decision', $was)
                ->update(['decision' => null, 'decided_by' => null, 'decided_at' => null]) === 0) {
                throw new DomainException('There is no decision to undo.');
            }

            if ($was === 'yes') {
                if (AdHandoff::where('video_id', $video->id)->where('status', 'new')->delete() === 0) {
                    throw new DomainException('Too late to undo: the Meta team has started ads on this video.');
                }
                if (Payout::where('video_id', $video->id)->whereNull('payment_id')->delete() === 0) {
                    throw new DomainException('Too late to undo: the creator has been paid for this video.');
                }
            }

            Activity::note($video->id, $user, "Undid the $was");
        });
    }

    private function decide(Video $video, User $user, string $decision): void
    {
        // The "still undecided" check is inside the update, so two people
        // clicking at once cannot both win.
        $changed = Video::whereKey($video->id)->where('is_top', true)->whereNull('decision')->update([
            'decision' => $decision,
            'decided_by' => $user->id,
            'decided_at' => $this->clock->now(),
        ]);

        if ($changed === 0) {
            throw new DomainException('This video is already decided, or is not in the top 20%.');
        }
    }
}
