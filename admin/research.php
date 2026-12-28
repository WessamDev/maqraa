<?php
require __DIR__ . '/../includes/init.php';
require_perm('research');
$title = 'الأبحاث';
include __DIR__ . '/../includes/header.php';
$st = ['مقترح', 'قيد الإعداد', 'قيد المراجعة', 'مكتمل', 'متوقف'];
render_crud([
    'table' => 'research', 'title' => 'إدارة الأبحاث', 'add_label' => 'إضافة بحث',
    'defaults' => ['status' => 'مقترح'],
    'fields' => [
        'title' => ['label' => 'عنوان البحث', 'required' => true],
        'researcher' => ['label' => 'الباحث'],
        'supervisor' => ['label' => 'المشرف'],
        'status' => ['label' => 'الحالة', 'type' => 'select', 'options' => opts($st)],
        'start_date' => ['label' => 'تاريخ البدء', 'type' => 'date'],
        'due_date' => ['label' => 'موعد التسليم', 'type' => 'date'],
        'summary' => ['label' => 'ملخص البحث', 'type' => 'textarea'],
        'file' => ['label' => 'ملف البحث (pdf/doc/docx/txt/صورة - حتى 10MB)', 'type' => 'file'],
    ],
    'columns' => ['title' => 'العنوان', 'researcher' => 'الباحث', 'supervisor' => 'المشرف', 'status' => 'الحالة', 'due_date' => 'التسليم', 'file' => 'الملف'],
    'format' => [
        'status' => fn($v) => '<span class="badge bg-' . (['مقترح' => 'secondary', 'قيد الإعداد' => 'primary', 'قيد المراجعة' => 'warning', 'مكتمل' => 'success', 'متوقف' => 'danger'][$v] ?? 'secondary') . '">' . e($v) . '</span>',
    ],
]);
include __DIR__ . '/../includes/footer.php';
