<?php

return [
    'label' => 'كوبون',
    'plural' => 'الكوبونات',
    'sections' => [
        'identity' => 'بيانات الكوبون',
        'limits' => 'الحدود',
        'validity' => 'الصلاحية',
    ],
    'fields' => [
        'code' => 'الكود',
        'type' => 'النوع',
        'value' => 'القيمة',
        'min_order_total' => 'أقل قيمة للطلب',
        'max_discount' => 'أقصى خصم',
        'max_uses' => 'أقصى عدد استخدامات',
        'used_count' => 'عدد الاستخدامات',
        'applies_to_pos' => 'يعمل على نقاط البيع',
        'applies_online' => 'يعمل أونلاين',
        'starts_at' => 'يبدأ في',
        'ends_at' => 'ينتهي في',
        'is_active' => 'نشط',
        'created_at' => 'تاريخ الإنشاء',
        'usage' => 'الاستخدام',
    ],
    'types' => [
        'percent' => 'نسبة مئوية',
        'fixed' => 'مبلغ ثابت',
    ],
    'actions' => [
        'duplicate' => 'نسخ',
        'activate' => 'تفعيل',
        'deactivate' => 'تعطيل',
        'generate_bulk' => 'توليد أكواد متعددة',
        'view_usage' => 'عرض الاستخدام',
    ],
    'filters' => [
        'active' => 'نشط',
        'type' => 'النوع',
        'channel' => 'القناة',
    ],
    'confirmations' => [
        'duplicate' => 'نسخ هذا الكوبون بكود جديد؟',
        'generate_bulk' => 'توليد أكواد الكوبون؟',
    ],
    'notifications' => [
        'duplicated' => 'تم نسخ الكوبون.',
        'activated' => 'تم تفعيل الكوبون.',
        'deactivated' => 'تم تعطيل الكوبون.',
        'generated' => 'تم توليد أكواد الكوبون.',
    ],
];
