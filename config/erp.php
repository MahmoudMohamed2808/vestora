<?php

return [
    'discount_limits' => [            // max manual discount % per role without approval
        'cashier' => 5,
        'branch-manager' => 20,
        'admin' => 100,
    ],
    'purchase_approval_limits' => [   // max PO total (EGP) a role can approve alone
        'purchaser' => 10000,
        'purchasing-manager' => 100000,
        'admin' => null,              // unlimited
    ],
    'invoice_match_tolerance' => 0.01, // fraction of invoice line value allowed as variance
    'reservation_ttl_minutes' => [
        'online_payment' => 30,
        'cod' => 1440,
    ],
    'return_window_days' => 14,
    'allow_negative_stock' => false,
];
