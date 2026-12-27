<?php

namespace Database\Seeders;

use App\Services\DemoWorld;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(DemoWorld $world): void
    {
        $world->reset();
    }
}
