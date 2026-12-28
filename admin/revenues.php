<?php
require __DIR__ . '/../includes/init.php';
require_perm('revenues');
$title = 'الإيرادات';
include __DIR__ . '/../includes/header.php';
render_crud([
    'table' => 'revenues', 'title' => 'الإيرادات', 'add_label' => 'إضافة إيراد',
    'query' => 'SELECT r.*, s.name AS sname FROM revenues r LEFT JOIN students s ON s.id=r.student_id',
    'order' => 'r.rev_date DESC, r.id DESC',
    'defaults' => ['rev_date' => date('Y-m-d')],
    'fields' => [
        'title' => ['label' => 'البيان', 'required' => true],
        'category' => ['label' => 'التصنيف', 'type' => 'select', 'dyn' => true, 'options' => cat_opts('revenue')],
        'amount' => ['label' => 'المبلغ', 'type' => 'number', 'required' => true],
        'rev_date' => ['label' => 'التاريخ', 'type' => 'date', 'required' => true],
        'student_id' => ['label' => 'الطالب (اختياري)', 'type' => 'select', 'sql' => 'SELECT id,name FROM students ORDER BY name'],
        'notes' => ['label' => 'ملاحظات', 'type' => 'textarea'],
    ],
    'columns' => ['rev_date' => 'التاريخ', 'title' => 'البيان', 'category' => 'التصنيف', 'sname' => 'الطالب', 'amount' => 'المبلغ'],
    'format' => ['amount' => fn($v) => money($v)],
    'sum' => ['amount' => 'إجمالي الإيرادات'],
]);
include __DIR__ . '/../includes/footer.php';
