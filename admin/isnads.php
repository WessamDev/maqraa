<?php
require __DIR__ . '/../includes/init.php';
require_perm('certificates');
$title = 'الأسانيد';
include __DIR__ . '/../includes/header.php';
render_crud([
    'table' => 'isnads', 'title' => 'الأسانيد في القراءات', 'add_label' => 'إضافة سند',
    'query' => "SELECT i.*, u.name AS owner, LENGTH(i.chain_text)-LENGTH(REPLACE(i.chain_text,CHAR(10),''))+1 AS n FROM isnads i LEFT JOIN users u ON u.id=i.teacher_id",
    'order' => 'i.id DESC',
    'fields' => [
        'title' => ['label' => 'عنوان السند (مثال: سند الشيخ فلان في رواية حفص عن عاصم)', 'required' => true],
        'riwaya' => ['label' => 'الرواية', 'type' => 'select', 'dyn' => true, 'options' => cat_opts('riwaya')],
        'teacher_id' => ['label' => 'صاحب السند (اتركه فارغاً ليكون سنداً عاماً متاحاً لكل الشيوخ)', 'type' => 'select', 'sql' => "SELECT id,name FROM users WHERE role IN ('teacher','admin') ORDER BY name"],
        'chain_text' => ['label' => 'السلسلة: سطر لكل راوٍ بدءاً من الشيخ المُجيز صعوداً إلى النبي ﷺ (يمكن كتابة بيان بعد " - " مثل الوفاة أو البلد)', 'type' => 'textarea', 'required' => true],
        'notes' => ['label' => 'ملاحظات'],
    ],
    'columns' => ['title' => 'العنوان', 'riwaya' => 'الرواية', 'owner' => 'صاحب السند', 'n' => 'عدد الرواة'],
    'format' => ['owner' => fn($v) => $v ? e($v) : '<span class="badge bg-secondary">عام</span>'],
]);
include __DIR__ . '/../includes/footer.php';
