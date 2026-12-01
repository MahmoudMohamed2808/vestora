<?php

return [
    'label' => 'الأدوات',
    'barcode' => [
        'label' => 'طباعة ملصقات الباركود',
        'plural' => 'ملصقات الباركود',
        'description' => 'اختر المتغيرات والكميات ثم اطبع أو نزّل الملصقات (50 × 25 مم).',
        'sections' => [
            'labels' => 'الملصقات',
            'options' => 'الخيارات',
        ],
        'fields' => [
            'variant' => 'المتغير',
            'quantity' => 'عدد النسخ',
            'template' => 'القالب',
            'show_price' => 'إظهار السعر',
            'show_name' => 'إظهار اسم المنتج',
        ],
        'templates' => [
            'standard' => 'قياسي (رمز الصنف، الباركود، السعر)',
            'compact' => 'مختصر (الباركود ورمز الصنف)',
        ],
        'actions' => [
            'print' => 'طباعة',
            'pdf' => 'تنزيل PDF',
            'add_line' => 'إضافة متغير',
        ],
        'notifications' => [
            'empty' => 'أضف متغيراً واحداً على الأقل قبل الطباعة.',
        ],
    ],
    'imports' => [
        'label' => 'مركز الاستيراد',
        'plural' => 'عمليات الاستيراد',
        'description' => 'سجل عمليات استيراد المنتجات والجرد والأرصدة الافتتاحية مع ملفات الأخطاء.',
        'fields' => [
            'type' => 'النوع',
            'file_name' => 'الملف',
            'status' => 'الحالة',
            'total_rows' => 'الصفوف',
            'imported_rows' => 'تم استيراده',
            'failed_rows' => 'فشل',
            'created_by' => 'استورد بواسطة',
            'created_at' => 'تاريخ الاستيراد',
        ],
        'types' => [
            'products' => 'المنتجات',
            'opening_balances' => 'الأرصدة الافتتاحية',
            'counts' => 'كميات الجرد',
            'price_update' => 'تحديث الأسعار',
        ],
        'statuses' => [
            'completed' => 'مكتمل',
            'partial' => 'مكتمل مع أخطاء',
            'failed' => 'فشل',
        ],
        'actions' => [
            'download_errors' => 'تنزيل الأخطاء',
        ],
    ],
    'opening_balance' => [
        'label' => 'استيراد الأرصدة الافتتاحية',
        'description' => 'استيراد لمرة واحدة للمخزون الافتتاحي لكل مستودع. كل صف ينشئ حركة opening_balance.',
        'fields' => [
            'warehouse' => 'المستودع',
            'file' => 'ملف CSV',
            'sku' => 'رمز الصنف',
            'quantity' => 'الكمية',
            'unit_cost' => 'تكلفة الوحدة',
        ],
        'actions' => [
            'import' => 'استيراد الأرصدة الافتتاحية',
            'download_template' => 'تنزيل القالب',
        ],
        'notifications' => [
            'imported' => 'تم استيراد الأرصدة الافتتاحية.',
            'already_imported' => 'هذا المستودع لديه حركات أرصدة افتتاحية بالفعل.',
            'failed' => 'تعذر استيراد الملف.',
        ],
    ],
    'price_update' => [
        'label' => 'تحديث الأسعار بالجملة',
        'description' => 'صفِّ المتغيرات، عاين السعر الجديد، ثم طبّق التغيير مع سجل تدقيق.',
        'sections' => [
            'filters' => 'التحديد',
            'change' => 'التغيير',
            'preview' => 'المعاينة',
        ],
        'fields' => [
            'category' => 'التصنيف',
            'brand' => 'الماركة',
            'supplier' => 'المورد',
            'change_type' => 'نوع التغيير',
            'amount' => 'المبلغ',
            'old_price' => 'السعر القديم',
            'new_price' => 'السعر الجديد',
        ],
        'change_types' => [
            'percent' => 'نسبة مئوية',
            'fixed' => 'مبلغ ثابت',
        ],
        'actions' => [
            'preview' => 'معاينة',
            'apply' => 'تطبيق التغييرات',
        ],
        'notifications' => [
            'previewed' => 'المعاينة جاهزة.',
            'applied' => 'تم تحديث الأسعار.',
            'empty' => 'لا توجد متغيرات تطابق الفلاتر.',
        ],
    ],
];
