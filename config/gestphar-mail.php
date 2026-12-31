<?php
$configuration = ['enabled' => env('GESTPHAR_MAIL_ENABLED', false)];


// GB11_MAIL_GLOBAL_DISABLE
// Preserve the complete mail architecture.
// Explicit activation is required in a future release.

$configuration['enabled'] = false;

return $configuration;

// /GB11_MAIL_GLOBAL_DISABLE
