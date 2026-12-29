<?php

return [
    // Enable only after production security and scheduler validation.
    'scheduler_enabled' => (bool) env('GESTPHAR_SCHEDULER_ENABLED', false),
];
