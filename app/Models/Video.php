<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Video extends Model
{
    /** Filters on the Videos page, in the order a video moves through them. */
    public const STAGES = [
        'failed' => 'Posting failed',
        'measuring' => 'Collecting numbers',
        'below' => 'Below the cut',
        'top' => 'Top 20%, to decide',
        'no' => 'Said no',
        'yes' => 'With Meta team',
        'paid' => 'Creator paid',
    ];

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'received_at' => 'immutable_datetime',
            'posted_at' => 'immutable_datetime',
            'metrics_at' => 'immutable_datetime',
            'decided_at' => 'immutable_datetime',
            'metrics_final' => 'boolean',
            'metrics_manual' => 'boolean',
            'is_top' => 'boolean',
            'hold_rate' => 'float',
            'score' => 'float',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Creator::class);
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function handoff(): HasOne
    {
        return $this->hasOne(AdHandoff::class);
    }

    public function payout(): HasOne
    {
        return $this->hasOne(Payout::class);
    }

    public function activity(): HasMany
    {
        return $this->hasMany(Activity::class);
    }

    public function engagementRate(): float
    {
        return $this->views ? $this->engagements / $this->views * 100 : 0;
    }

    public function playUrl(): ?string
    {
        return match (true) {
            $this->sample_key !== null => asset("samples/{$this->sample_key}.mp4"),
            $this->file_path !== null => route('videos.file', $this),
            default => null,
        };
    }

    public function posterUrl(): ?string
    {
        return $this->sample_key ? asset("samples/{$this->sample_key}.jpg") : null;
    }

    public function stage(): string
    {
        return match (true) {
            $this->post_status === 'failed' => 'failed',
            $this->decision === 'yes' => $this->payout?->payment_id ? 'paid' : 'yes',
            $this->decision === 'no' => 'no',
            $this->is_top => 'top',
            $this->rank !== null => 'below',
            default => 'measuring',
        };
    }

    public function scopeInStage(Builder $query, string $stage): void
    {
        match ($stage) {
            'failed' => $query->where('post_status', 'failed'),
            'measuring' => $query->where('post_status', '!=', 'failed')->whereNull('rank'),
            'below' => $query->whereNotNull('rank')->where('is_top', false),
            'top' => $query->where('is_top', true)->whereNull('decision'),
            'no' => $query->where('decision', 'no'),
            'yes' => $query->where('decision', 'yes')->whereHas('payout', fn ($q) => $q->whereNull('payment_id')),
            'paid' => $query->whereHas('payout', fn ($q) => $q->whereNotNull('payment_id')),
            default => null,
        };
    }
}
