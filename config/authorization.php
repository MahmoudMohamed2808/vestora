<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Company-wide roles
    |--------------------------------------------------------------------------
    |
    | Users with one of these roles see and act on data from every branch.
    | All other users are limited to their own branch plus central records
    | that have no branch assigned.
    |
    */
    'company_wide_roles' => [
        'super-admin',
        'owner',
        'admin',
    ],
];
