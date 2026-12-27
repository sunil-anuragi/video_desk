<?php

namespace App\Http\Controllers;

use App\Services\DemoWorld;
use Illuminate\Http\RedirectResponse;

class DemoController extends Controller
{
    public function __construct()
    {
        abort_unless(config('desk.demo'), 404);
    }

    public function skipWeek(DemoWorld $world): RedirectResponse
    {
        set_time_limit(120);
        $world->skipWeek();

        return redirect()->route('review')->with('status', 'A week has passed. New videos came in and the week before was ranked.');
    }

    public function reset(DemoWorld $world): RedirectResponse
    {
        set_time_limit(120);
        $world->reset();

        return redirect()->route('review')->with('status', 'Started over with fresh made-up data.');
    }
}
