<?php
require __DIR__ . '/../includes/init.php';
require_role([]);
$title = 'المستخدمون';
include __DIR__ . '/../includes/header.php';
render_crud([
    'table' => 'users', 'title' => 'الموظفون والشيوخ', 'add_label' => 'إضافة مستخدم',
    'defaults' => ['role' => 'teacher'],
    'where' => "role IN ('admin','teacher','accountant')", 'own' => "role IN ('admin','teacher','accountant')",
    'fields' => [
        'name' => ['label' => 'الاسم', 'required' => true],
        'username' => ['label' => 'اسم المستخدم', 'required' => true],
        'password' => ['label' => 'كلمة المرور', 'type' => 'password'],
        'phone' => ['label' => 'الهاتف', 'type' => 'tel'],
        'email' => ['label' => 'البريد الإلكتروني'],
        'role' => ['label' => 'الصلاحية', 'type' => 'select', 'required' => true, 'options' => ['admin' => 'مدير (كل الصلاحيات)', 'teacher' => 'معلم (الطلاب والحصص والاختبارات والأبحاث)', 'accountant' => 'محاسب (الحسابات)']],
    ],
    'columns' => ['name' => 'الاسم', 'username' => 'اسم المستخدم', 'phone' => 'الهاتف', 'role' => 'الصلاحية'],
    'format' => ['name' => fn($v, $r) => avatar_html($r['photo'], $v, 28) . ' ' . e($v)],
    'row_actions' => fn($r) => '<a class="btn btn-sm btn-outline-success" title="البروفايل والصورة" href="profile.php?id=' . (int)$r['id'] . '"><i class="bi bi-person-circle"></i></a> ',
]);
include __DIR__ . '/../includes/footer.php';
