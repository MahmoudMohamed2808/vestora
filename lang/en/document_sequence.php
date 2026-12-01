<?php

return [
    'label' => 'Document sequence',
    'plural' => 'Document sequences',
    'fields' => [
        'document_type' => 'Document type',
        'branch' => 'Branch',
        'prefix' => 'Prefix',
        'year' => 'Year',
        'last_number' => 'Last number',
        'padding' => 'Padding',
        'next_preview' => 'Next number',
        'created_at' => 'Created at',
        'updated_at' => 'Updated at',
    ],
    'actions' => [
        'reset_sequence' => 'Reset sequence',
    ],
    'filters' => [
        'document_type' => 'Document type',
        'branch' => 'Branch',
        'year' => 'Year',
    ],
    'notifications' => [
        'reset' => 'Document sequence reset.',
    ],
    'confirmations' => [
        'reset_heading' => 'Reset this document sequence?',
        'reset_description' => 'The next document of this type will start again from 1. This action is audited.',
    ],
];
