<?php
require __DIR__ . '/../includes/init.php';
require_perm('teachers_list');
$title = 'الشيوخ';
$rows = $pdo->query("SELECT u.id, u.name, u.photo,
  (SELECT COUNT(*) FROM halaqat h WHERE h.teacher_id=u.id) AS halaqat,
  (SELECT COUNT(*) FROM students s JOIN halaqat h ON h.id=s.halaqa_id WHERE h.teacher_id=u.id AND s.status='active') AS students,
  (SELECT COALESCE(SUM(CASE kind WHEN 'مستحق' THEN amount ELSE -amount END),0) FROM teacher_accounts a WHERE a.teacher_id=u.id) AS balance
  FROM users u WHERE u.role='teacher' OR EXISTS (SELECT 1 FROM halaqat h WHERE h.teacher_id=u.id) ORDER BY u.name")->fetchAll();
$isAcc = $_SESSION['user']['role'] === 'accountant';
include __DIR__ . '/../includes/header.php';
?>
<h4 class="mb-3">الشيوخ والمعلمون</h4>
<div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
<thead class="table-light"><tr><th>الشيخ</th><th>الحلقات</th><th>الطلاب</th><th>المستحق له</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
<tr><td><?= avatar_html($r['photo'], $r['name'], 32) ?> <?= e($r['name']) ?></td><td><?= (int)$r['halaqat'] ?></td><td><?= (int)$r['students'] ?></td><td><?= money($r['balance']) ?></td>
<td><a class="btn btn-sm btn-success" href="teacher.php?id=<?= (int)$r['id'] ?><?= $isAcc ? '&tab=accounts' : '' ?>">فتح الصفحة</a></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="5" class="text-center text-muted py-4">لا يوجد معلمون. أضفهم من صفحة المستخدمين بصلاحية معلم.</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
