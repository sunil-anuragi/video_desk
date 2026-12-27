<?php

namespace App\Services;

use App\Channel\DumpingChannel;
use App\Jobs\PostVideo;
use App\Models\AdHandoff;
use App\Models\Creator;
use App\Models\Payout;
use App\Models\User;
use App\Models\Video;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Made-up creators and videos. History is built by running the same posting,
 * ranking, deciding and paying code the app uses, one week at a time.
 */
class DemoWorld
{
    private const FIRST = ['Aanya', 'Aiden', 'Amara', 'Bea', 'Bruno', 'Camila', 'Chidi', 'Dana', 'Devon', 'Elif', 'Emeka', 'Farah', 'Felix', 'Gia', 'Hana', 'Hugo', 'Imani', 'Isla', 'Jonah', 'Kavya', 'Kenji', 'Lena', 'Luca', 'Mara', 'Mateo', 'Nadia', 'Noor', 'Omar', 'Priya', 'Quinn', 'Rafael', 'Rhea', 'Sami', 'Sofia', 'Tariq', 'Tess', 'Uma', 'Viktor', 'Yara', 'Zane'];

    private const LAST = ['Abara', 'Bell', 'Castillo', 'Desai', 'Eriksen', 'Fontaine', 'Grant', 'Haddad', 'Iyer', 'Jansen', 'Kowalski', 'Lindqvist', 'Mehta', 'Novak', 'Okafor', 'Park', 'Quist', 'Rossi', 'Sato', 'Torres', 'Ueda', 'Varga', 'Walsh', 'Yilmaz', 'Zhou'];

    private const TITLES = [
        'serum' => ['My 10-second morning serum routine', 'I tried this serum for 30 days', 'Three serum mistakes I kept making'],
        'coffee' => ['Iced coffee without a machine', 'The mug that keeps coffee hot till noon', 'Ranking my coffee orders'],
        'shoes' => ['Do these shoes survive a rainy run?', 'First 5k in new shoes', 'Unboxing the lightest shoes I own'],
        'headphones' => ['Headphones on a loud train: honest test', 'I wore these headphones for a week', 'Cheap vs pricey headphones'],
        'lunchbox' => ['Packing a week of lunches in 20 minutes', 'This lunch box does not leak. I checked.', 'What I eat on office days'],
        'lamp' => ['One lamp fixed my dark desk', 'Desk setup, before and after', 'The lamp everyone asks me about'],
        'bottle' => ['Drinking enough water, finally', 'I dropped this bottle ten times', 'Gym bag check: what stays in'],
        'plant' => ['The plant I cannot kill', 'Repotting day, start to finish', 'Small flat, lots of plants'],
    ];

    public function __construct(
        private Clock $clock,
        private DumpingChannel $channel,
        private Numbers $numbers,
        private Ranking $ranking,
        private Decisions $decisions,
        private Payroll $payroll,
    ) {}

    /** Wipe everything and build a fresh world, paused on a Thursday. */
    public function reset(int $creators = 300, int $pastWeeks = 4): void
    {
        $this->wipe();

        $thisMonday = CarbonImmutable::now()->startOfWeek(CarbonInterface::MONDAY);

        DB::transaction(function () use ($creators, $pastWeeks, $thisMonday) {
            $admin = $this->staff();
            $this->creators($creators);

            $this->clock->travelTo($thisMonday->subWeeks($pastWeeks));
            $today = $thisMonday->addDays(3)->setTime(10, 0);
            for ($ago = $pastWeeks; $ago >= 0; $ago--) {
                $this->runUntil($today->subWeeks($ago));
            }

            // The newest ranked week is left for the visitor to decide.
            for ($ago = $pastWeeks; $ago >= 2; $ago--) {
                $this->finishWeek($thisMonday->subWeeks($ago), $ago, $admin);
            }

            $this->clock->travelTo($today);
            $this->clock->save();
        });
    }

    public function skipWeek(): void
    {
        DB::transaction(function () {
            $this->runUntil($this->clock->now()->addWeek());
            $this->clock->save();
        });
    }

    /** Creators send, videos post, numbers come in and finished weeks get ranked. */
    private function runUntil(CarbonImmutable $end): void
    {
        $start = $this->clock->now();

        for ($week = $start->startOfWeek(CarbonInterface::MONDAY); $week < $end; $week = $week->addWeek()) {
            foreach ($this->sentDuring($week) as $row) {
                if ($row['received_at'] < $start || $row['received_at'] >= $end) {
                    continue;
                }
                $video = Video::create($row);
                $this->clock->travelTo($row['received_at']);
                (new PostVideo($video->id))->handle($this->channel, $this->clock);
            }
        }

        $this->clock->travelTo($end);
        $this->numbers->collect();
        $this->ranking->lockReadyWeeks();
    }

    /** Each made-up creator sends 2 or 3 videos, at any time in the week. People who signed up send their own. */
    private function sentDuring(CarbonImmutable $monday): array
    {
        $random = new Randomizer(new Mt19937(crc32('week-'.$monday->toDateString())));
        $rows = [];

        foreach (Creator::whereNull('password')->orderBy('id')->pluck('id') as $creatorId) {
            for ($n = $random->getInt(2, 3); $n > 0; $n--) {
                $key = array_keys(self::TITLES)[$random->getInt(0, count(self::TITLES) - 1)];
                $rows[] = [
                    'creator_id' => $creatorId,
                    'title' => self::TITLES[$key][$random->getInt(0, 2)],
                    'sample_key' => $key,
                    'received_at' => $monday->addDays($random->getInt(0, 6))->setTime($random->getInt(7, 21), $random->getInt(0, 59)),
                ];
            }
        }

        usort($rows, fn ($a, $b) => $a['received_at'] <=> $b['received_at']);

        return $rows;
    }

    private function finishWeek(CarbonImmutable $monday, int $weeksAgo, User $admin): void
    {
        $random = new Randomizer(new Mt19937($weeksAgo));
        $weekStart = $monday->toDateString();

        $this->clock->travelTo($monday->addDays(10)->setTime(14, 30));
        foreach (Video::with('creator')->where('week_start', $weekStart)->where('is_top', true)->orderBy('rank')->get() as $video) {
            $random->getInt(1, 100) <= 85 ? $this->decisions->yes($video, $admin) : $this->decisions->no($video, $admin);
        }

        $handoffs = AdHandoff::whereHas('video', fn ($q) => $q->where('week_start', $weekStart))->get();
        foreach ($handoffs as $handoff) {
            if ($weeksAgo === 2 && $random->getInt(1, 100) <= 40) {
                continue; // still waiting for the Meta team
            }
            $handoff->update([
                'status' => $weeksAgo >= 4 ? 'done' : 'running',
                'campaign' => 'UGC-'.$monday->format('md').'-'.$handoff->id,
                'started_at' => $monday->addDays(11)->setTime(11, 0),
                'ended_at' => $weeksAgo >= 4 ? $monday->addDays(20)->setTime(18, 0) : null,
            ]);
        }

        if ($weeksAgo >= 3) {
            $this->clock->travelTo($monday->addDays(14)->setTime(15, 0));
            $ready = Payout::whereNull('payment_id')
                ->whereHas('video', fn ($q) => $q->where('week_start', $weekStart))
                ->whereHas('creator', fn ($q) => $q->whereNotNull('pay_to'))
                ->pluck('id')->all();
            if ($ready) {
                $this->payroll->markPaid($ready, 'BANK-'.$this->clock->now()->format('ymd'), $admin);
            }
        }
    }

    private function staff(): User
    {
        foreach ([['Robin', 'desk', 'admin'], ['Jo', 'meta', 'meta'], ['Sam', 'pay', 'pay']] as [$name, $box, $role]) {
            User::updateOrCreate(['email' => "$box@example.com"], ['name' => $name, 'role' => $role, 'password' => 'password']);
        }

        return User::where('role', 'admin')->firstOrFail();
    }

    private function creators(int $count): void
    {
        $random = new Randomizer(new Mt19937(300));
        $names = [];
        foreach (self::FIRST as $first) {
            foreach (self::LAST as $last) {
                $names[] = "$first $last";
            }
        }

        foreach (array_slice($random->shuffleArray($names), 0, $count) as $name) {
            $handle = Str::slug($name, '.');
            Creator::create([
                'name' => $name,
                'handle' => $handle,
                'email' => "$handle@example.com",
                'send_token' => Str::random(32),
                'fee_cents' => [10000, 12500, 15000, 20000][$random->getInt(0, 3)],
                'pay_to' => $random->getInt(1, 100) <= 4 ? null : 'Demo bank •••• '.$random->getInt(1000, 9999),
            ]);
        }
    }

    private function wipe(): void
    {
        Schema::withoutForeignKeyConstraints(function () {
            foreach (['activity', 'payouts', 'payments', 'ad_handoffs', 'weeks', 'videos', 'creators', 'settings'] as $table) {
                DB::table($table)->truncate();
            }
        });
        Storage::deleteDirectory('creator-videos');
    }
}
