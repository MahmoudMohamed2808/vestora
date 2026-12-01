<?php

return [
    'label' => 'فرع',
    'plural' => 'الفروع',
    'sections' => [
        'identity' => 'بيانات الفرع',
        'contact' => 'بيانات الاتصال',
        'status' => 'الحالة',
        'stock' => 'ملخص المخزون',
    ],
    'fields' => [
        'name' => 'الاسم',
        'code' => 'الكود',
        'phone' => 'الهاتف',
        'address' => 'العنوان',
        'city' => 'المدينة',
        'is_active' => 'نشط',
        'is_online_fulfillment' => 'يجهز الطلبات الإلكترونية',
        'warehouses_count' => 'المخازن',
        'registers_count' => 'الكاشيرات',
        'users_count' => 'المستخدمون',
        'created_at' => 'تاريخ الإنشاء',
        'updated_at' => 'تاريخ التحديث',
        'deleted_at' => 'تاريخ الحذف',
    ],
    'actions' => [
        'activate' => 'تفعيل',
        'deactivate' => 'تعطيل',
        'enable_online_fulfillment' => 'تمكين التجهيز الإلكتروني',
        'disable_online_fulfillment' => 'تعطيل التجهيز الإلكتروني',
    ],
    'filters' => [
        'active' => 'نشط',
        'online_fulfillment' => 'التجهيز الإلكتروني',
    ],
    'relations' => [
        'warehouses' => 'المخازن',
        'registers' => 'الكاشيرات',
        'users' => 'المستخدمون',
    ],
    'widgets' => [
        'today_sales' => 'مبيعات اليوم',
        'open_shifts' => 'الورديات المفتوحة',
        'low_stock' => 'أصناف منخفضة المخزون',
        'sales_description' => 'المبيعات المكتملة والمؤكدة',
        'shifts_description' => 'الكاشيرات المفتوحة حاليًا',
        'low_stock_description' => 'الأصناف عند حد إعادة الطلب أو أقل',
    ],
    'notifications' => [
        'activated' => 'تم تفعيل الفرع.',
        'deactivated' => 'تم تعطيل الفرع.',
        'online_enabled' => 'تم تمكين التجهيز الإلكتروني.',
        'online_disabled' => 'تم تعطيل التجهيز الإلكتروني.',
    ],
];
