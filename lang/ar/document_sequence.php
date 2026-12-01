<?php

return [
    'label' => 'تسلسل مستند',
    'plural' => 'تسلسلات المستندات',
    'fields' => [
        'document_type' => 'نوع المستند',
        'branch' => 'الفرع',
        'prefix' => 'البادئة',
        'year' => 'السنة',
        'last_number' => 'آخر رقم',
        'padding' => 'عدد الخانات',
        'next_preview' => 'الرقم التالي',
        'created_at' => 'تاريخ الإنشاء',
        'updated_at' => 'تاريخ التحديث',
    ],
    'actions' => [
        'reset_sequence' => 'إعادة تعيين التسلسل',
    ],
    'filters' => [
        'document_type' => 'نوع المستند',
        'branch' => 'الفرع',
        'year' => 'السنة',
    ],
    'notifications' => [
        'reset' => 'تمت إعادة تعيين تسلسل المستند.',
    ],
    'confirmations' => [
        'reset_heading' => 'إعادة تعيين تسلسل هذا المستند؟',
        'reset_description' => 'سيبدأ المستند التالي من هذا النوع من الرقم 1 مرة أخرى. يتم تسجيل هذا الإجراء في سجل التدقيق.',
    ],
];
