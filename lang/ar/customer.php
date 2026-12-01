<?php

return [
    'label' => 'عميل',
    'plural' => 'العملاء',
    'sections' => [
        'identity' => 'بيانات العميل',
        'credit' => 'الرصيد والولاء',
        'addresses' => 'العناوين',
    ],
    'fields' => [
        'name' => 'الاسم',
        'phone' => 'الهاتف',
        'email' => 'البريد الإلكتروني',
        'gender' => 'النوع',
        'birth_date' => 'تاريخ الميلاد',
        'store_credit' => 'رصيد المتجر',
        'loyalty_points' => 'نقاط الولاء',
        'credit_limit' => 'حد الائتمان',
        'balance' => 'الرصيد',
        'notes' => 'ملاحظات',
        'created_at' => 'تاريخ الإنشاء',
        'addresses_count' => 'العناوين',
        'user' => 'حساب المتجر',
        'label' => 'التسمية',
        'recipient_name' => 'اسم المستلم',
        'governorate' => 'المحافظة',
        'city' => 'المدينة',
        'address_line' => 'العنوان',
        'is_default' => 'افتراضي',
    ],
    'genders' => [
        'male' => 'ذكر',
        'female' => 'أنثى',
    ],
    'actions' => [
        'adjust_store_credit' => 'تعديل رصيد المتجر',
        'adjust_loyalty_points' => 'تعديل نقاط الولاء',
        'merge' => 'دمج العملاء المكررين',
        'link_storefront' => 'ربط بحساب المتجر',
        'export' => 'تصدير',
    ],
    'filters' => [
        'has_balance' => 'لديه رصيد',
        'linked' => 'مرتبط بالمتجر',
    ],
    'relations' => [
        'addresses' => 'العناوين',
        'sales' => 'المبيعات',
        'returns' => 'المرتجعات',
    ],
    'confirmations' => [
        'adjust_store_credit' => 'تطبيق تعديل رصيد المتجر؟',
        'adjust_loyalty_points' => 'تطبيق تعديل نقاط الولاء؟',
        'merge' => 'دمج العميل المحدد في هذا السجل؟ سيتم حذف المكرر.',
    ],
    'notifications' => [
        'store_credit_adjusted' => 'تم تعديل رصيد المتجر.',
        'loyalty_adjusted' => 'تم تعديل نقاط الولاء.',
        'merged' => 'تم دمج العملاء.',
        'linked' => 'تم ربط حساب المتجر.',
    ],
];
