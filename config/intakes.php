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

];
