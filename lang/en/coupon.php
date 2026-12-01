<?php

return [
    'label' => 'Coupon',
    'plural' => 'Coupons',
    'sections' => [
        'identity' => 'Coupon details',
        'limits' => 'Limits',
        'validity' => 'Validity',
    ],
    'fields' => [
        'code' => 'Code',
        'type' => 'Type',
        'value' => 'Value',
        'min_order_total' => 'Minimum order total',
        'max_discount' => 'Maximum discount',
        'max_uses' => 'Maximum uses',
        'used_count' => 'Used',
        'applies_to_pos' => 'Applies to POS',
        'applies_online' => 'Applies online',
        'starts_at' => 'Starts at',
        'ends_at' => 'Ends at',
        'is_active' => 'Active',
        'created_at' => 'Created at',
        'usage' => 'Usage',
    ],
    'types' => [
        'percent' => 'Percentage',
        'fixed' => 'Fixed amount',
    ],
    'actions' => [
        'duplicate' => 'Duplicate',
        'activate' => 'Activate',
        'deactivate' => 'Deactivate',
        'generate_bulk' => 'Generate bulk codes',
        'view_usage' => 'View usage',
    ],
    'filters' => [
        'active' => 'Active',
        'type' => 'Type',
        'channel' => 'Channel',
    ],
    'confirmations' => [
        'duplicate' => 'Duplicate this coupon with a new code?',
        'generate_bulk' => 'Generate the coupon codes?',
    ],
    'notifications' => [
        'duplicated' => 'Coupon duplicated.',
        'activated' => 'Coupon activated.',
        'deactivated' => 'Coupon deactivated.',
        'generated' => 'Coupon codes generated.',
    ],
];
