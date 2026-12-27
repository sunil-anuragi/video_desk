<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('creators', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('handle')->unique();
            $table->string('email');
            $table->string('send_token', 40)->unique(); // their private send link
            $table->unsignedInteger('fee_cents');       // paid per selected video
            $table->string('pay_to')->nullable();       // where the money goes
        });

        Schema::create('videos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('creator_id')->constrained();
            $table->string('title');
            $table->string('sample_key')->nullable(); // one of these three holds the video
            $table->string('file_path')->nullable();
            $table->string('link_url', 2000)->nullable();
            $table->dateTime('received_at')->index();

            $table->string('post_status')->default('waiting')->index(); // waiting, posted, failed
            $table->unsignedTinyInteger('post_attempts')->default(0);
            $table->string('post_error')->nullable();
            $table->string('external_id')->nullable()->unique();
            $table->dateTime('posted_at')->nullable();
            $table->date('week_start')->nullable(); // Monday of the week it was posted

            $table->unsignedBigInteger('views')->nullable();
            $table->decimal('hold_rate', 5, 2)->nullable(); // % who watched to the end
            $table->unsignedBigInteger('engagements')->nullable();
            $table->dateTime('metrics_at')->nullable();
            $table->boolean('metrics_final')->default(false);
            $table->boolean('metrics_manual')->default(false);

            $table->unsignedTinyInteger('views_pct')->nullable();
            $table->unsignedTinyInteger('hold_pct')->nullable();
            $table->unsignedTinyInteger('engagement_pct')->nullable();
            $table->decimal('score', 5, 2)->nullable();
            $table->unsignedInteger('rank')->nullable();
            $table->boolean('is_top')->default(false);

            $table->string('decision')->nullable(); // yes, no
            $table->foreignId('decided_by')->nullable()->constrained('users');
            $table->dateTime('decided_at')->nullable();

            $table->index(['week_start', 'is_top', 'rank']);
        });

        // A row here means the ranking for that week is final.
        Schema::create('weeks', function (Blueprint $table) {
            $table->id();
            $table->date('week_start')->unique();
            $table->unsignedInteger('video_count');
            $table->unsignedInteger('top_count');
            $table->dateTime('locked_at');
        });

        Schema::create('ad_handoffs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('video_id')->unique()->constrained();
            $table->string('status')->default('new')->index(); // new, running, done
            $table->string('campaign')->nullable();
            $table->dateTime('sent_at');
            $table->dateTime('started_at')->nullable();
            $table->dateTime('ended_at')->nullable();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('creator_id')->constrained();
            $table->unsignedInteger('amount_cents');
            $table->string('pay_to');
            $table->string('reference');
            $table->foreignId('paid_by')->constrained('users');
            $table->dateTime('paid_at');
        });

        // One row per selected video. The unique key is what stops double pay.
        Schema::create('payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('video_id')->unique()->constrained();
            $table->foreignId('creator_id')->constrained();
            $table->unsignedInteger('amount_cents');
            $table->dateTime('owed_at');
            $table->foreignId('payment_id')->nullable()->constrained();
        });

        // Who did what, kept even when a decision is undone.
        Schema::create('activity', function (Blueprint $table) {
            $table->id();
            $table->foreignId('video_id')->constrained();
            $table->foreignId('user_id')->nullable()->constrained();
            $table->string('what');
            $table->dateTime('at');
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->string('value');
        });
    }

    public function down(): void
    {
        foreach (['settings', 'activity', 'payouts', 'payments', 'ad_handoffs', 'weeks', 'videos', 'creators'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
