<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Phase 2 supplier payments
    |--------------------------------------------------------------------------
    |
    | Credit and partial supplier payments are a phase 2 capability. The
    | billing service implements them fully, but the mutating methods stay
    | disabled until this flag is turned on.
    |
    */
    'supplier_payments' => env('FEATURE_SUPPLIER_PAYMENTS', false),
];
