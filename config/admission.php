<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Admission control
    |--------------------------------------------------------------------------
    |
    | The maximum number of web requests allowed to run at the same time.
    | Beyond this limit, further requests receive a friendly "site is busy"
    | 503 page (with a jittered Retry-After) instead of piling onto an
    | already saturated server. Size this to roughly match the PHP-FPM
    | pool / Apache worker count, leaving headroom for queue workers.
    | Set ADMISSION_MAX_CONCURRENT=0 to disable admission control.
    |
    */

    'enabled' => (bool) env('ADMISSION_ENABLED', true),
    'max_concurrent' => (int) env('ADMISSION_MAX_CONCURRENT', 100),

    /*
    | Seconds a rejected request is told to wait. A random value inside
    | this range is used per rejection so waiting clients do not all
    | retry in the same second and create a new spike.
    */

    'retry_after_min' => (int) env('ADMISSION_RETRY_AFTER_MIN', 5),
    'retry_after_max' => (int) env('ADMISSION_RETRY_AFTER_MAX', 15),

    /*
    | Lifetime of the in-flight counter key. The counter is decremented in
    | a finally block for every admitted request; the TTL only exists so a
    | hard-killed request (where finally never runs) cannot leak a slot
    | forever. Admission counts are therefore approximate under crashes.
    */

    'counter_ttl' => (int) env('ADMISSION_COUNTER_TTL', 120),

];
