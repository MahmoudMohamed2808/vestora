<?php

return [
    'label' => 'Register',
    'plural' => 'Registers',
    'sections' => [
        'identity' => 'Register details',
    ],
    'fields' => [
        'name' => 'Name',
        'branch' => 'Branch',
        'warehouse' => 'Selling warehouse',
        'is_active' => 'Active',
        'open_shift' => 'Open shift',
        'created_at' => 'Created at',
        'updated_at' => 'Updated at',
    ],
    'filters' => [
        'active' => 'Active',
        'branch' => 'Branch',
    ],
];
