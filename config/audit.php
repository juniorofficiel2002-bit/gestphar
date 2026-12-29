<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Conservation du journal administratif
    |--------------------------------------------------------------------------
    */

    'retention_enabled' => env(
        'AUDIT_RETENTION_ENABLED',
        false
    ),

];