<?php
require __DIR__ . '/../includes/init.php';
require_perm('halaqat');
$title = 'الحلقات';
include __DIR__ . '/../includes/header.php';
render_crud([
    'table' => 'halaqat', 'title' => 'إدارة الحلقات', 'add_label' => 'إضافة حلقة',
    'query' => 'SELECT h.*, u.name AS teacher, (SELECT COUNT(*) FROM students s WHERE s.halaqa_id=h.id) AS cnt FROM halaqat h LEFT JOIN users u ON u.id=h.teacher_id',
    'order' => 'h.id DESC',
    'fields' => [
        'name' => ['label' => 'اسم الحلقة', 'required' => true],
        'teacher_id' => ['label' => 'المعلم', 'type' => 'select', 'sql' => "SELECT id,name FROM users WHERE role IN ('teacher','admin') ORDER BY name"],
        'schedule' => ['label' => 'المواعيد (مثال: بعد العصر - السبت إلى الأربعاء)'],
        'location' => ['label' => 'المكان'],
        'notes' => ['label' => 'ملاحظات', 'type' => 'textarea'],
    ],
    'columns' => ['name' => 'الحلقة', 'teacher' => 'المعلم', 'schedule' => 'المواعيد', 'location' => 'المكان', 'cnt' => 'عدد الطلاب'],
]);
include __DIR__ . '/../includes/footer.php';
