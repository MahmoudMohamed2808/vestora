<?php

return [
    'label' => 'طريقة دفع',
    'plural' => 'طرق الدفع',
    'fields' => [
        'name' => 'الاسم',
        'code' => 'الكود',
        'type' => 'النوع',
        'is_active' => 'نشطة',
        'available_in_pos' => 'متاحة في الكاشير',
        'available_online' => 'متاحة عبر الإنترنت',
        'created_at' => 'تاريخ الإنشاء',
        'updated_at' => 'تاريخ التحديث',
    ],
    'types' => [
        'cash' => 'نقدي',
        'card' => 'بطاقة',
        'wallet' => 'محفظة',
        'bank' => 'تحويل بنكي',
        'online' => 'إلكتروني',
        'cod' => 'الدفع عند الاستلام',
    ],
    'filters' => [
        'active' => 'نشطة',
        'type' => 'النوع',
        'pos' => 'متاحة في الكاشير',
        'online' => 'متاحة عبر الإنترنت',
    ],
];
