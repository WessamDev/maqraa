<?php
function teacher_scope($tid) {
    return 'SELECT s.id FROM students s JOIN halaqat h ON h.id=s.halaqa_id WHERE h.teacher_id=' . (int)$tid;
}
function cfg_lessons($tid = null, $self = null) {
    $c = [
        'table' => 'lessons', 'title' => 'الحصص والحضور والتسميع', 'add_label' => 'تسجيل حصة',
        'query' => 'SELECT l.*, s.name AS sname FROM lessons l JOIN students s ON s.id=l.student_id',
        'order' => 'l.lesson_date DESC, l.id DESC',
        'defaults' => ['lesson_date' => date('Y-m-d'), 'attendance' => 'حاضر'],
        'fields' => [
            'student_id' => ['label' => 'الطالب', 'type' => 'select', 'required' => true, 'sql' => "SELECT id,name FROM students WHERE status='active' ORDER BY name"],
            'lesson_date' => ['label' => 'التاريخ', 'type' => 'date', 'required' => true],
            'attendance' => ['label' => 'الحضور', 'type' => 'select', 'options' => opts(['حاضر', 'غائب', 'متأخر', 'معتذر'])],
            'lesson_type' => ['label' => 'نوع الحصة', 'type' => 'select', 'dyn' => true, 'options' => cat_opts('lesson')],
            'part_range' => ['label' => 'المقرر (من سورة/آية إلى سورة/آية)'],
            'rating' => ['label' => 'التقدير', 'type' => 'select', 'options' => opts(['ممتاز', 'جيد جداً', 'جيد', 'مقبول', 'ضعيف'])],
            'notes' => ['label' => 'ملاحظات', 'type' => 'textarea'],
        ],
        'columns' => ['lesson_date' => 'التاريخ', 'sname' => 'الطالب', 'attendance' => 'الحضور', 'lesson_type' => 'النوع', 'part_range' => 'المقرر', 'rating' => 'التقدير'],
    ];
    if ($tid) {
        $sc = teacher_scope($tid);
        $c['where'] = "l.student_id IN ($sc)";
        $c['own'] = "student_id IN ($sc)";
        $c['fields']['student_id']['sql'] = "SELECT id,name FROM students WHERE status='active' AND id IN ($sc) ORDER BY name";
        $c['self'] = $self;
    }
    return $c;
}
function cfg_exams($tid = null, $self = null) {
    $c = [
        'table' => 'exams', 'title' => 'اختبارات الطلاب', 'add_label' => 'إضافة اختبار',
        'query' => 'SELECT x.*, s.name AS sname, IF(x.max_score>0, ROUND(x.score/x.max_score*100,1), 0) AS pct FROM exams x JOIN students s ON s.id=x.student_id',
        'order' => 'x.exam_date DESC, x.id DESC',
        'defaults' => ['exam_date' => date('Y-m-d'), 'max_score' => 100],
        'fields' => [
            'student_id' => ['label' => 'الطالب', 'type' => 'select', 'required' => true, 'sql' => 'SELECT id,name FROM students ORDER BY name'],
            'exam_date' => ['label' => 'تاريخ الاختبار', 'type' => 'date', 'required' => true],
            'exam_type' => ['label' => 'نوع الاختبار', 'type' => 'select', 'dyn' => true, 'options' => cat_opts('exam')],
            'part_range' => ['label' => 'المقرر المختبَر'],
            'score' => ['label' => 'الدرجة', 'type' => 'number', 'required' => true],
            'max_score' => ['label' => 'الدرجة العظمى', 'type' => 'number', 'required' => true],
            'examiner' => ['label' => 'المختبِر'],
            'notes' => ['label' => 'ملاحظات', 'type' => 'textarea'],
        ],
        'columns' => ['exam_date' => 'التاريخ', 'sname' => 'الطالب', 'exam_type' => 'النوع', 'part_range' => 'المقرر', 'score' => 'الدرجة', 'pct' => 'النسبة'],
        'format' => [
            'score' => fn($v, $r) => e($v . ' / ' . $r['max_score']),
            'pct' => fn($v) => '<span class="badge bg-' . ($v >= 90 ? 'success' : ($v >= 70 ? 'primary' : ($v >= 50 ? 'warning' : 'danger'))) . '">' . e($v) . '%</span>',
        ],
    ];
    if ($tid) {
        $sc = teacher_scope($tid);
        $c['where'] = "x.student_id IN ($sc)";
        $c['own'] = "student_id IN ($sc)";
        $c['fields']['student_id']['sql'] = "SELECT id,name FROM students WHERE id IN ($sc) ORDER BY name";
        $c['self'] = $self;
    }
    return $c;
}
