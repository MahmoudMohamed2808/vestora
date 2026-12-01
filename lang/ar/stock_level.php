<?php

return [
    'label' => 'رصيد مخزون',
    'plural' => 'أرصدة المخزون',
    'fields' => [
        'variant' => 'الصنف',
        'warehouse' => 'المخزن',
        'branch' => 'الفرع',
        'on_hand' => 'المتاح فعليًا',
        'reserved' => 'المحجوز',
        'damaged' => 'التالف',
        'available' => 'القابل للبيع',
        'last_counted_at' => 'آخر جرد',
    ],
    'filters' => [
        'warehouse' => 'المخزن',
        'branch' => 'الفرع',
        'category' => 'الفئة',
        'low_stock' => 'مخزون منخفض',
        'zero_stock' => 'مخزون صفر',
        'damaged_only' => 'التالف فقط',
    ],
    'actions' => [
        'manual_adjustment' => 'تسوية يدوية',
        'mark_damaged' => 'تسجيل تالف',
        'view_ledger' => 'عرض السجل',
        'export' => 'تصدير',
        'import_opening_balances' => 'استيراد الأرصدة الافتتاحية',
        'create_transfer' => 'إنشاء تحويل',
        'create_purchase_request' => 'إنشاء طلب شراء',
    ],
];
