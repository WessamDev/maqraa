<?php
require __DIR__ . '/../includes/init.php';
require_login();
$role = $_SESSION['user']['role'];
$uid = (int)$_SESSION['user']['id'];
if ($role === 'teacher') redirect('teacher.php');
$title = 'الرئيسية';
$AREA = 'portal';

if ($role === 'student') {
    $sid = (int)scalar('SELECT student_id FROM users WHERE id=?', [$uid]);
    $s = $pdo->prepare('SELECT s.*, h.name AS halaqa, h.teacher_id FROM students s LEFT JOIN halaqat h ON h.id=s.halaqa_id WHERE s.id=?');
    $s->execute([$sid]);
    $st = $s->fetch();
    include __DIR__ . '/../includes/portal_header.php';
    if (!$st) echo '<div class="alert alert-warning">حسابك غير مرتبط بملف طالب بعد، تواصل مع إدارة الحلقة.</div>';
    else render_student_page($st, ['edit_photo' => false, 'followups' => false, 'fees' => true, 'pay' => true]);
    include __DIR__ . '/../includes/footer.php';
    exit;
}

// ولي الأمر: بطاقات الأبناء
$c = $pdo->prepare("SELECT s.*, h.name AS halaqa, t.name AS sheikh,
  (SELECT COUNT(*) FROM lessons l WHERE l.student_id=s.id) AS tot,
  (SELECT COUNT(*) FROM lessons l WHERE l.student_id=s.id AND l.attendance IN ('حاضر','متأخر')) AS att,
  (SELECT AVG(x.score/x.max_score*100) FROM exams x WHERE x.student_id=s.id AND x.max_score>0) AS avg,
  (SELECT COUNT(*) FROM fees f WHERE f.student_id=s.id AND f.status='unpaid') AS unpaid,
  (SELECT COUNT(*) FROM assignments a WHERE a.student_id=s.id AND a.status='مطلوب' AND a.due_date<CURDATE()) AS late_hw
  FROM guardian_students gs JOIN students s ON s.id=gs.student_id LEFT JOIN halaqat h ON h.id=s.halaqa_id LEFT JOIN users t ON t.id=h.teacher_id
  WHERE gs.user_id=? ORDER BY s.name");
$c->execute([$uid]);
$kids = $c->fetchAll();
include __DIR__ . '/../includes/portal_header.php';
?>
<h4 class="mb-3">أبنائي</h4>
<div class="row g-3">
<?php foreach ($kids as $k): ?>
  <div class="col-md-6 col-lg-4"><div class="card h-100"><div class="card-body text-center">
    <?= avatar_html($k['photo'], $k['name'], 80, 'mb-2 border border-2 border-success-subtle') ?>
    <h5 class="mb-0"><?= e($k['name']) ?></h5>
    <div class="text-muted small mb-2"><?= e($k['halaqa']) ?> <?= $k['sheikh'] ? '— الشيخ ' . e($k['sheikh']) : '' ?></div>
    <div class="row g-2 text-center mb-3">
      <div class="col-6"><div class="border rounded py-1"><div class="small text-muted">الحضور</div><b><?= $k['tot'] ? round($k['att'] / $k['tot'] * 100) . '%' : '—' ?></b></div></div>
      <div class="col-6"><div class="border rounded py-1"><div class="small text-muted">الاختبارات</div><b><?= $k['avg'] !== null ? round($k['avg']) . '%' : '—' ?></b></div></div>
    </div>
    <?php if ($k['unpaid']): ?><span class="badge bg-warning text-dark mb-2">رسوم غير مدفوعة: <?= (int)$k['unpaid'] ?></span><br><?php endif; ?>
    <?php if ($k['late_hw']): ?><span class="badge bg-danger mb-2">واجبات متأخرة: <?= (int)$k['late_hw'] ?></span><br><?php endif; ?>
    <a class="btn btn-success btn-sm" href="child.php?id=<?= (int)$k['id'] ?>">التفاصيل</a>
  </div></div></div>
<?php endforeach; if (!$kids): ?><div class="col-12"><div class="alert alert-warning">لم يتم ربط حسابك بأي طالب بعد، تواصل مع إدارة الحلقة.</div></div><?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
