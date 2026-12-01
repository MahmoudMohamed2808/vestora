<?php

return [
    'label' => 'مصروف شراء',
    'plural' => 'مصروفات الشراء',
    'sections' => [
        'identity' => 'بيانات المصروف',
        'links' => 'ربط المستندات',
    ],
    'fields' => [
        'supplier' => 'المورد',
        'receipt' => 'إذن الاستلام',
        'invoice' => 'فاتورة المورد',
        'type' => 'النوع',
        'amount' => 'المبلغ',
        'expense_date' => 'تاريخ المصروف',
        'is_allocated' => 'موزع على تكلفة الصنف',
        'created_by' => 'أنشئ بواسطة',
        'notes' => 'ملاحظات',
        'created_at' => 'تاريخ الإنشاء',
    ],
    'types' => [
        'freight' => 'شحن',
        'customs' => 'جمارك',
        'handling' => 'مناولة',
        'insurance' => 'تأمين',
        'other' => 'أخرى',
    ],
    'actions' => [
        'link' => 'ربط بإذن استلام أو فاتورة',
        'allocate_cost' => 'توزيع على تكلفة الصنف',
    ],
    'filters' => [
        'supplier' => 'المورد',
        'type' => 'النوع',
        'allocated' => 'موزع',
    ],
    'notifications' => [
        'linked' => 'تم ربط المصروف.',
    ],
];
