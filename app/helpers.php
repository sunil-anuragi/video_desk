<?php

use Carbon\CarbonImmutable;

function money(int $cents): string
{
    return config('desk.currency_symbol').number_format($cents / 100, $cents % 100 ? 2 : 0);
}

/** "21–27 Dec" for the week that starts on the given Monday. */
function week_label(string $weekStart): string
{
    $from = CarbonImmutable::parse($weekStart);
    $to = $from->addDays(6);

    return $from->format($from->month === $to->month ? 'j' : 'j M').'–'.$to->format('j M');
}
