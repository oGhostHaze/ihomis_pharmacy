<?php

// Both apps on this host MUST resolve to the same directory. Multi-host setups
// require shared storage with working cross-host advisory file locking.
return [
    'claim_path' => env('DISPENSING_CLAIM_PATH', dirname(base_path()) . '/storage/framework/dispensing-claims'),
    'claim_seconds' => 120,
];
