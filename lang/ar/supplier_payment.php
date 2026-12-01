<?php

return [
    'label' => 'دفعة مورد',
    'plural' => 'مدفوعات الموردين',
    'sections' => [
        'identity' => 'بيانات الدفعة',
        'allocations' => 'التوزيعات',
    ],
    'fields' => [
        'number' => 'الرقم',
        'supplier' => 'المورد',
        'payment_method' => 'طريقة الدفع',
        'amount' => 'المبلغ',
        'unallocated' => 'غير موزع',
        'paid_at' => 'تاريخ الدفع',
        'reference' => 'المرجع',
        'created_by' => 'أنشئ بواسطة',
        'notes' => 'ملاحظات',
        'created_at' => 'تاريخ الإنشاء',
        'invoice' => 'الفاتورة',
        'allocation_amount' => 'المبلغ الموزع',
        'invoice_total' => 'إجمالي الفاتورة',
        'invoice_outstanding' => 'المتبقي',
    ],
    'actions' => [
        'allocate' => 'توزيع',
        'print_voucher' => 'طباعة إيصال الدفع',
    ],
    'filters' => [
        'supplier' => 'المورد',
        'date_range' => 'تاريخ الدفع',
    ],
    'relations' => [
        'allocations' => 'التوزيعات',
    ],
    'confirmations' => [
        'allocate' => 'توزيع هذه الدفعة على الفواتير المحددة؟',
    ],
    'notifications' => [
        'allocated' => 'تم توزيع الدفعة.',
    ],
    'print' => [
        'title' => 'إيصال دفع مورد',
        'supplier' => 'المورد',
        'amount' => 'المبلغ',
        'method' => 'طريقة الدفع',
        'date' => 'التاريخ',
        'reference' => 'المرجع',
        'signature' => 'توقيع المستلم',
    ],
];
