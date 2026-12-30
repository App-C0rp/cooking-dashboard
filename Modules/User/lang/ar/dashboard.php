<?php

declare(strict_types=1);

return [
    'user' => ['singular' => 'مستخدم', 'plural' => 'المستخدمون'],
    'fields' => [
        'id' => 'الرقم التعريفي',
        'name' => 'الاسم',
        'phone' => 'رقم الهاتف',
        'type' => 'نوع الحساب',
        'created_at' => 'تاريخ الإنشاء',
    ],
    'types' => [
        'all' => 'الكل',
        'registered' => 'مسجّل',
        'guest' => 'زائر',
    ],
];
