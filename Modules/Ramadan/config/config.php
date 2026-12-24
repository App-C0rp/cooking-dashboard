<?php

return [
    /*
    | The first day of Ramadan (`Y-m-d`, e.g. 2027-02-08). Leave it empty outside Ramadan: the card then says Ramadan
    | is not on. Set it once Dar al-Ifta announces the start.
    */
    'start_date' => env('RAMADAN_START_DATE'),

    /*
    | How many days this Ramadan has: 29 or 30.
    */
    'days' => (int) env('RAMADAN_DAYS', 30),

    /*
    | Where prayer times are calculated: Cairo, for every user ("مواعيد القاهرة"). The time zone is
    | `app.local_timezone`.
    */
    'latitude' => 30.0444,
    'longitude' => 31.2357,
];
