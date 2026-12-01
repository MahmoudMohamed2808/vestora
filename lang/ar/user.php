<?php

return [
    'label' => 'مستخدم',
    'plural' => 'المستخدمون',
    'sections' => [
        'identity' => 'بيانات المستخدم',
        'access' => 'الصلاحيات والتعيين',
        'security' => 'الأمان',
    ],
    'fields' => [
        'name' => 'الاسم',
        'email' => 'البريد الإلكتروني',
        'phone' => 'الهاتف',
        'password' => 'كلمة المرور',
        'password_confirmation' => 'تأكيد كلمة المرور',
        'branch' => 'الفرع',
        'default_warehouse' => 'المخزن الافتراضي',
        'roles' => 'الأدوار',
        'is_active' => 'نشط',
        'email_verified_at' => 'تاريخ التحقق من البريد',
        'two_factor_confirmed_at' => 'تاريخ تأكيد المصادقة الثنائية',
        'last_login_at' => 'آخر تسجيل دخول',
        'created_at' => 'تاريخ الإنشاء',
        'updated_at' => 'تاريخ التحديث',
    ],
    'actions' => [
        'reset_password' => 'إرسال رابط إعادة تعيين كلمة المرور',
        'send_verification' => 'إرسال بريد التحقق',
        'reset_two_factor' => 'إعادة تعيين المصادقة الثنائية',
        'activate' => 'تفعيل',
        'deactivate' => 'تعطيل',
        'assign_branch' => 'تعيين الفرع والمخزن',
    ],
    'filters' => [
        'active' => 'نشط',
        'branch' => 'الفرع',
        'role' => 'الدور',
    ],
    'relations' => [
        'shifts' => 'ورديات الكاشير',
        'activities' => 'النشاط',
    ],
    'notifications' => [
        'reset_link_sent' => 'تم إرسال رابط إعادة تعيين كلمة المرور.',
        'verification_sent' => 'تم إرسال بريد التحقق.',
        'two_factor_reset' => 'تمت إعادة تعيين المصادقة الثنائية.',
        'activated' => 'تم تفعيل المستخدم.',
        'deactivated' => 'تم تعطيل المستخدم.',
        'branch_assigned' => 'تم تحديث تعيين الفرع.',
    ],
];
