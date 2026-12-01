<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Control number format
    |--------------------------------------------------------------------------
    |
    | One pattern for every intake type. Placeholders: {prefix}, {year},
    | {sequence}. Sequence is always five digits. Planner default pending
    | Elmer's ok: MED-2026-00001.
    |
    */

    'control_number_format' => env('INTAKE_CONTROL_NUMBER_FORMAT', '{prefix}-{year}-{sequence}'),

    /*
    |--------------------------------------------------------------------------
    | Per-intake-type prefixes
    |--------------------------------------------------------------------------
    |
    | Sequences are per (intake_type, year). The old AMS wrote YYYY-MM-#####
    | with no type prefix (app/Models/GeneralIntake.php) and could collide
    | across GL, CA, and Cheque. v2 keeps prefixes distinct so the unique
    | index on intakes.control_number holds while each type has its own
    | series. GL uses MED to match the documented example. Official prefixes
    | are confirmed when Elmer signs off — change this map, not the code.
    |
    */

    'control_number_prefixes' => [
        'GL' => 'MED',
        'CA' => 'CA',
        'Cheque' => 'CHQ',
    ],

    /*
    |--------------------------------------------------------------------------
    | Intake calendar timezone
    |--------------------------------------------------------------------------
    |
    | Application timezone stays UTC. Control numbers and yearly fund totals
    | use this timezone so a submit at 2027-01-01 07:00 Asia/Manila is 2027
    | even when UTC is still 2026-12-31.
    |
    */

    'timezone' => env('INTAKE_TIMEZONE', 'Asia/Manila'),

    /*
    |--------------------------------------------------------------------------
    | Fund-source yearly totals
    |--------------------------------------------------------------------------
    |
    | Statuses whose assistance_amount counts toward yearly fund-source
    | totals. Planner default pending Elmer's ok: Approved + Released,
    | keyed by the Manila calendar year of approved_at. Draft, For review,
    | and Returned never count. Change this list, not the query.
    |
    */

    'fund_total_statuses' => ['approved', 'released'],

];
