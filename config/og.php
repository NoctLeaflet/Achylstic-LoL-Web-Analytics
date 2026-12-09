<?php

// The pictures shown when a link to a player or a match is shared (Discord, WhatsApp, ...).
return [
    // The finished pictures are kept here, so they are drawn once per hour at most.
    'cache_path' => storage_path('app/og'),
    'cache_minutes' => 60,
];
