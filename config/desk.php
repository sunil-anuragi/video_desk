<?php

return [
    // Demo mode turns on the movable date, the one-click sign in and "Start over".
    'demo' => env('DESK_DEMO', true),

    // Share of each week's videos that make the shortlist, in percent.
    'top_percent' => 20,

    // Every video is judged on its numbers at this age, so early posts get no head start.
    'measure_hours' => 72,

    // Below this many views, hold and engagement rates are noise and score zero.
    'min_views_for_rates' => 500,

    // How the score is built. Must add up to 100.
    'weights' => ['views' => 50, 'hold' => 30, 'engagement' => 20],

    'currency_symbol' => '$',
    // What a creator who signs up is paid per selected video, until the desk changes it.
    'new_creator_fee_cents' => 10000,

    'max_upload_mb' => 100,
];
