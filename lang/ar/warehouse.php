<?php

return [
    'label' => 'مخزن',
    'plural' => 'المخازن',
    'sections' => [
        'identity' => 'بيانات المخزن',
        'settings' => 'الإعدادات',
    ],
    'fields' => [
        'name' => 'الاسم',
        'code' => 'الكود',
        'branch' => 'الفرع',
        'branch_helper' => 'اتركه فارغًا لمخزن مركزي مشترك بين جميع الفروع.',
        'type' => 'النوع',
        'is_sellable' => 'قابل للبيع',
        'is_active' => 'نشط',
        'stock_levels_count' => 'أسطر المخزون',
        'created_at' => 'تاريخ الإنشاء',
        'updated_at' => 'تاريخ التحديث',
        'deleted_at' => 'تاريخ الحذف',
    ],
    'types' => [
        'main' => 'رئيسي',
        'branch' => 'فرع',
        'backroom' => 'مخزن خلفي',
        'damaged' => 'تالف',
    ],
    'actions' => [
        'activate' => 'تفعيل',
        'deactivate' => 'تعطيل',
        'enable_sellable' => 'تعيينه قابلًا للبيع',
        'disable_sellable' => 'تعيينه غير قابل للبيع',
        'export_stock' => 'تصدير قائمة المخزون',
    ],
    'filters' => [
        'active' => 'نشط',
        'sellable' => 'قابل للبيع',
        'type' => 'النوع',
        'branch' => 'الفرع',
    ],
    'relations' => [
        'stock_levels' => 'أرصدة المخزون',
    ],
    'notifications' => [
        'activated' => 'تم تفعيل المخزن.',
        'deactivated' => 'تم تعطيل المخزن.',
        'sellable_enabled' => 'أصبح مخزون المخزن قابلًا للبيع.',
        'sellable_disabled' => 'لم يعد مخزون المخزن قابلًا للبيع.',
    ],
];
