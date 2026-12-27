<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('creators', function (Blueprint $table) {
            $table->string('password')->nullable(); // only creators who signed up themselves have one
        });
    }

    public function down(): void
    {
        Schema::table('creators', fn (Blueprint $table) => $table->dropColumn('password'));
    }
};
