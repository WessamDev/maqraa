<?php
require __DIR__ . '/../includes/init.php';
require_perm('donations');
$title = 'التبرعات';
include __DIR__ . '/../includes/header.php';
render_crud([
    'table' => 'donations', 'title' => 'التبرعات', 'add_label' => 'إضافة تبرع',
    'order' => 'don_date DESC, id DESC',
    'defaults' => ['don_date' => date('Y-m-d')],
    'fields' => [
        'donor_name' => ['label' => 'اسم المتبرع', 'required' => true],
        'phone' => ['label' => 'الهاتف', 'type' => 'tel'],
        'amount' => ['label' => 'المبلغ', 'type' => 'number', 'required' => true],
        'don_date' => ['label' => 'التاريخ', 'type' => 'date', 'required' => true],
        'donation_type' => ['label' => 'نوع التبرع', 'type' => 'select', 'dyn' => true, 'options' => cat_opts('donation')],
        'purpose' => ['label' => 'الغرض (مثال: جوائز، مصاحف، رواتب)'],
        'notes' => ['label' => 'ملاحظات', 'type' => 'textarea'],
    ],
    'columns' => ['don_date' => 'التاريخ', 'donor_name' => 'المتبرع', 'donation_type' => 'النوع', 'purpose' => 'الغرض', 'amount' => 'المبلغ'],
    'format' => ['amount' => fn($v) => money($v)],
    'sum' => ['amount' => 'إجمالي التبرعات'],
]);
include __DIR__ . '/../includes/footer.php';
