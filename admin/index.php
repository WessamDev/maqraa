<?php
require __DIR__ . '/../includes/init.php';
require_login();
$title = 'لوحة التحكم';
$y = (int)date('Y');
$students = scalar("SELECT COUNT(*) FROM students WHERE status='active'");
$halaqat = scalar('SELECT COUNT(*) FROM halaqat');
$lessonsM = scalar('SELECT COUNT(*) FROM lessons WHERE YEAR(lesson_date)=? AND MONTH(lesson_date)=?', [$y, (int)date('n')]);
$avg = scalar('SELECT AVG(score/max_score*100) FROM exams WHERE max_score>0');
$resActive = scalar("SELECT COUNT(*) FROM research WHERE status<>'مكتمل'");
$showFin = has_perm('finance');
if ($showFin) {
    $rev = monthly('revenues', 'rev_date', $y); $don = monthly('donations', 'don_date', $y); $exp = monthly('expenses', 'exp_date', $y);
    $tr = array_sum($rev); $td = array_sum($don); $te = array_sum($exp);
}
$recent = $pdo->query('SELECT e.*, s.name sname FROM exams e JOIN students s ON s.id=e.student_id ORDER BY e.exam_date DESC, e.id DESC LIMIT 6')->fetchAll();
include __DIR__ . '/../includes/header.php';
?>
<h4 class="mb-3">لوحة التحكم</h4>
<div class="row g-3 mb-4">
<?php foreach ([['الطلاب المنتظمون', $students, 'bi-people'], ['الحلقات', $halaqat, 'bi-journal-bookmark'], ['حصص هذا الشهر', $lessonsM, 'bi-calendar-check'], ['متوسط الاختبارات', $avg !== null ? round($avg, 1) . '%' : '—', 'bi-award'], ['أبحاث غير مكتملة', $resActive, 'bi-file-earmark-text']] as $c): ?>
  <div class="col-6 col-lg"><div class="card stat"><div class="card-body d-flex justify-content-between align-items-center">
    <div><div class="text-muted small"><?= $c[0] ?></div><div class="fs-3 fw-bold"><?= e($c[1]) ?></div></div>
    <i class="bi <?= $c[2] ?> fs-1 text-success opacity-50"></i></div></div></div>
<?php endforeach; ?>
</div>

<?php if ($showFin): ?>
<div class="row g-3 mb-4">
  <div class="col-md-3"><div class="card text-bg-success"><div class="card-body"><div>إيرادات <?= $y ?></div><div class="fs-4 fw-bold"><?= money($tr) ?></div></div></div></div>
  <div class="col-md-3"><div class="card text-bg-info"><div class="card-body"><div>تبرعات <?= $y ?></div><div class="fs-4 fw-bold"><?= money($td) ?></div></div></div></div>
  <div class="col-md-3"><div class="card text-bg-danger"><div class="card-body"><div>مصروفات <?= $y ?></div><div class="fs-4 fw-bold"><?= money($te) ?></div></div></div></div>
  <div class="col-md-3"><div class="card text-bg-dark"><div class="card-body"><div>الرصيد</div><div class="fs-4 fw-bold"><?= money($tr + $td - $te) ?></div></div></div></div>
</div>
<div class="card mb-4"><div class="card-body"><canvas id="ch" height="90"></canvas></div></div>
<?php endif; ?>

<div class="card"><div class="card-header fw-bold">آخر الاختبارات</div>
<div class="table-responsive"><table class="table mb-0">
<thead><tr><th>الطالب</th><th>التاريخ</th><th>النوع</th><th>الجزء</th><th>الدرجة</th></tr></thead><tbody>
<?php foreach ($recent as $r): ?>
<tr><td><?= e($r['sname']) ?></td><td><?= e($r['exam_date']) ?></td><td><?= e($r['exam_type']) ?></td><td><?= e($r['part_range']) ?></td><td><?= e($r['score']) ?> / <?= e($r['max_score']) ?></td></tr>
<?php endforeach; if (!$recent): ?><tr><td colspan="5" class="text-center text-muted">لا توجد اختبارات بعد</td></tr><?php endif; ?>
</tbody></table></div></div>

<?php if ($showFin): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('ch'),{type:'bar',data:{labels:['يناير','فبراير','مارس','أبريل','مايو','يونيو','يوليو','أغسطس','سبتمبر','أكتوبر','نوفمبر','ديسمبر'],
datasets:[{label:'إيرادات',data:<?= json_encode($rev) ?>,backgroundColor:'#198754'},{label:'تبرعات',data:<?= json_encode($don) ?>,backgroundColor:'#0dcaf0'},{label:'مصروفات',data:<?= json_encode($exp) ?>,backgroundColor:'#dc3545'}]},
options:{plugins:{title:{display:true,text:'الحركة المالية الشهرية <?= $y ?>'}}}});
</script>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
