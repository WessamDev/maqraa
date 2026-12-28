<?php
require __DIR__ . '/../includes/init.php';
require_perm('expenses');
$title = 'المصروفات';
include __DIR__ . '/../includes/header.php';
render_crud([
    'table' => 'expenses', 'title' => 'المصروفات', 'add_label' => 'إضافة مصروف',
    'order' => 'exp_date DESC, id DESC',
    'defaults' => ['exp_date' => date('Y-m-d')],
    'fields' => [
        'title' => ['label' => 'البيان', 'required' => true],
        'category' => ['label' => 'التصنيف', 'type' => 'select', 'dyn' => true, 'options' => cat_opts('expense')],
        'amount' => ['label' => 'المبلغ', 'type' => 'number', 'required' => true],
        'exp_date' => ['label' => 'التاريخ', 'type' => 'date', 'required' => true],
        'notes' => ['label' => 'ملاحظات', 'type' => 'textarea'],
    ],
    'columns' => ['exp_date' => 'التاريخ', 'title' => 'البيان', 'category' => 'التصنيف', 'amount' => 'المبلغ'],
    'format' => ['amount' => fn($v) => money($v)],
    'sum' => ['amount' => 'إجمالي المصروفات'],
]);
include __DIR__ . '/../includes/footer.php';
