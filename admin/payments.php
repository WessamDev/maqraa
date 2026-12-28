<?php
require __DIR__ . '/../includes/init.php';
require_perm('payments');
$title = 'المدفوعات';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $id = (int)($_POST['id'] ?? 0);
    if (($_POST['action'] ?? '') === 'approve') {
        try { flash(mark_payment_paid($id) ? 'تم تأكيد الدفع وإضافته للإيرادات' : 'الدفعة مؤكدة من قبل', 'success'); } catch (Throwable $e) { flash('تعذر التأكيد', 'danger'); }
    } elseif (($_POST['action'] ?? '') === 'reject') {
        $pdo->prepare("UPDATE payments SET status='rejected' WHERE id=? AND status='pending'")->execute([$id]);
        flash('تم رفض الدفعة');
    }
    redirect('payments.php' . (isset($_GET['s']) ? '?s=' . urlencode($_GET['s']) : ''));
}
$fs = in_array($_GET['s'] ?? '', ['pending', 'paid', 'failed', 'rejected'], true) ? $_GET['s'] : '';
$sql = 'SELECT p.*, f.title ftitle, s.name sname FROM payments p JOIN fees f ON f.id=p.fee_id JOIN students s ON s.id=f.student_id' . ($fs ? ' WHERE p.status=?' : '') . ' ORDER BY p.id DESC LIMIT 300';
$q = $pdo->prepare($sql); $q->execute($fs ? [$fs] : []); $rows = $q->fetchAll();
$by = $pdo->query("SELECT method, SUM(amount) t FROM payments WHERE status='paid' GROUP BY method")->fetchAll(PDO::FETCH_KEY_PAIR);
$labels = pay_labels();
$stl = ['pending' => ['بانتظار التأكيد', 'warning'], 'paid' => ['مدفوعة', 'success'], 'failed' => ['فشلت', 'danger'], 'rejected' => ['مرفوضة', 'secondary']];
$pend = (int)scalar("SELECT COUNT(*) FROM payments WHERE status='pending'");
include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
  <h4 class="m-0">المدفوعات <?= $pend ? '<span class="badge bg-warning text-dark">' . $pend . ' بانتظار التأكيد</span>' : '' ?></h4>
  <div class="btn-group">
    <?php foreach ([''=>'الكل','pending'=>'بانتظار التأكيد','paid'=>'مدفوعة','failed'=>'فاشلة','rejected'=>'مرفوضة'] as $k=>$l): ?>
      <a class="btn btn-sm btn-outline-success <?= $fs === $k ? 'active' : '' ?>" href="payments.php<?= $k ? '?s=' . $k : '' ?>"><?= $l ?></a>
    <?php endforeach; ?>
  </div>
</div>
<?php if ($by): ?><div class="row g-2 mb-3"><?php foreach ($by as $m => $t): ?>
  <div class="col-6 col-md-3 col-lg-2"><div class="card"><div class="card-body py-2"><div class="small text-muted"><?= e($labels[$m] ?? $m) ?></div><div class="fw-bold text-success"><?= money($t) ?></div></div></div></div>
<?php endforeach; ?></div><?php endif; ?>
<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
<thead class="table-light"><tr><th>التاريخ</th><th>الطالب</th><th>البيان</th><th>الوسيلة</th><th>المبلغ</th><th>الدافع</th><th>المرجع</th><th>الحالة</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $p): ?>
<tr><td><?= e($p['created_at']) ?></td><td><?= e($p['sname']) ?></td><td><?= e($p['ftitle']) ?></td><td><?= e($labels[$p['method']] ?? $p['method']) ?></td>
<td><?= money($p['amount']) ?><?= $p['foreign_amount'] ? '<br><small class="text-muted">' . e($p['foreign_amount'] . ' ' . $p['foreign_currency']) . '</small>' : '' ?></td>
<td><?= e($p['payer_name']) ?><br><small dir="ltr"><?= e($p['payer_phone']) ?></small></td>
<td><?= e($p['reference_no'] ?: $p['gateway_ref']) ?><?= $p['receipt_file'] ? '<br><a target="_blank" href="' . e(root_url()) . '/uploads/' . e($p['receipt_file']) . '">الإيصال</a>' : '' ?></td>
<td><span class="badge bg-<?= $stl[$p['status']][1] ?? 'secondary' ?>"><?= e($stl[$p['status']][0] ?? $p['status']) ?></span></td>
<td class="text-nowrap"><?php if ($p['status'] === 'pending' || $p['status'] === 'failed'): ?>
  <form method="post" class="d-inline" onsubmit="return confirm('تأكيد استلام المبلغ؟')"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="approve"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn btn-sm btn-success">تأكيد</button></form>
  <?php if ($p['status'] === 'pending'): ?><form method="post" class="d-inline" onsubmit="return confirm('رفض هذه الدفعة؟')"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="reject"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn btn-sm btn-outline-danger">رفض</button></form><?php endif; ?>
<?php endif; ?></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="9" class="text-center text-muted py-4">لا توجد مدفوعات</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
