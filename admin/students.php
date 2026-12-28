<?php
require __DIR__ . '/../includes/init.php';
require_perm('students');
$title = 'الطلاب';
include __DIR__ . '/../includes/header.php';
render_crud([
    'table' => 'students', 'title' => 'إدارة الطلاب', 'add_label' => 'إضافة طالب',
    'query' => 'SELECT s.*, h.name AS halaqa FROM students s LEFT JOIN halaqat h ON h.id=s.halaqa_id',
    'order' => 's.id DESC',
    'defaults' => ['status' => 'active', 'join_date' => date('Y-m-d')],
    'fields' => [
        'name' => ['label' => 'اسم الطالب', 'required' => true],
        'birth_date' => ['label' => 'تاريخ الميلاد', 'type' => 'date'],
        'phone' => ['label' => 'هاتف الطالب', 'type' => 'tel'],
        'guardian_name' => ['label' => 'ولي الأمر'],
        'guardian_phone' => ['label' => 'هاتف ولي الأمر', 'type' => 'tel'],
        'halaqa_id' => ['label' => 'الحلقة', 'type' => 'select', 'sql' => 'SELECT id,name FROM halaqat ORDER BY name'],
        'join_date' => ['label' => 'تاريخ الالتحاق', 'type' => 'date'],
        'level' => ['label' => 'المستوى / المحفوظ حالياً'],
        'status' => ['label' => 'الحالة', 'type' => 'select', 'options' => ['active' => 'منتظم', 'inactive' => 'منقطع', 'graduated' => 'متخرج']],
        'notes' => ['label' => 'ملاحظات', 'type' => 'textarea'],
    ],
    'columns' => ['name' => 'الطالب', 'halaqa' => 'الحلقة', 'guardian_phone' => 'هاتف ولي الأمر', 'level' => 'المستوى', 'status' => 'الحالة'],
    'format' => ['name' => fn($v, $r) => avatar_html($r['photo'], $v, 28) . ' ' . e($v), 'status' => fn($v) => e(['active' => 'منتظم', 'inactive' => 'منقطع', 'graduated' => 'متخرج'][$v] ?? $v)],
    'row_actions' => fn($r) => '<a class="btn btn-sm btn-outline-success" title="ملف الطالب" href="student_view.php?id=' . (int)$r['id'] . '"><i class="bi bi-person-lines-fill"></i></a> ',
]);
include __DIR__ . '/../includes/footer.php';
