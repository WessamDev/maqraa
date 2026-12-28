<?php
require __DIR__ . '/../includes/init.php';
require_perm('finance');
$title = 'التقرير المالي';
$from = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['from'] ?? '') ? $_GET['from'] : date('Y-01-01');
$to = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['to'] ?? '') ? $_GET['to'] : date('Y-12-31');
$sum = fn($t, $c) => (float)scalar("SELECT COALESCE(SUM(amount),0) FROM `$t` WHERE `$c` BETWEEN ? AND ?", [$from, $to]);
$tr = $sum('revenues', 'rev_date'); $td = $sum('donations', 'don_date'); $te = $sum('expenses', 'exp_date');
$by = function ($t, $c) use ($pdo, $from, $to) {
    $s = $pdo->prepare("SELECT COALESCE(category,'غير مصنف') cat, SUM(amount) total FROM `$t` WHERE `$c` BETWEEN ? AND ? GROUP BY cat ORDER BY total DESC");
    $s->execute([$from, $to]); return $s->fetchAll();
};
$y = (int)substr($from, 0, 4);
$rev = monthly('revenues', 'rev_date', $y); $don = monthly('donations', 'don_date', $y); $exp = monthly('expenses', 'exp_date', $y);
include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h4 class="m-0">التقرير المالي</h4>
  <button class="btn btn-outline-secondary no-print" onclick="window.print()"><i class="bi bi-printer"></i> طباعة</button>
</div>
<form class="row g-2 mb-4 no-print">
  <div class="col-auto"><label class="form-label">من</label><input type="date" name="from" value="<?= e($from) ?>" class="form-control"></div>
  <div class="col-auto"><label class="form-label">إلى</label><input type="date" name="to" value="<?= e($to) ?>" class="form-control"></div>
  <div class="col-auto align-self-end"><button class="btn btn-success">عرض</button></div>
</form>
<div class="row g-3 mb-4">
  <div class="col-md-3"><div class="card text-bg-success"><div class="card-body">الإيرادات<div class="fs-4 fw-bold"><?= money($tr) ?></div></div></div></div>
  <div class="col-md-3"><div class="card text-bg-info"><div class="card-body">التبرعات<div class="fs-4 fw-bold"><?= money($td) ?></div></div></div></div>
  <div class="col-md-3"><div class="card text-bg-danger"><div class="card-body">المصروفات<div class="fs-4 fw-bold"><?= money($te) ?></div></div></div></div>
  <div class="col-md-3"><div class="card text-bg-dark"><div class="card-body">صافي الرصيد<div class="fs-4 fw-bold"><?= money($tr + $td - $te) ?></div></div></div></div>
</div>
<div class="row g-3 mb-4">
<?php foreach ([['الإيرادات حسب التصنيف', $by('revenues', 'rev_date')], ['المصروفات حسب التصنيف', $by('expenses', 'exp_date')]] as [$h, $data]): ?>
  <div class="col-md-6"><div class="card"><div class="card-header fw-bold"><?= $h ?></div>
  <table class="table mb-0"><tbody>
  <?php foreach ($data as $d): ?><tr><td><?= e($d['cat']) ?></td><td class="text-end"><?= money($d['total']) ?></td></tr><?php endforeach; ?>
  <?php if (!$data): ?><tr><td class="text-muted text-center">لا توجد بيانات</td></tr><?php endif; ?>
  </tbody></table></div></div>
<?php endforeach; ?>
</div>
<div class="card"><div class="card-body"><canvas id="ch" height="90"></canvas></div></div>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('ch'),{type:'line',data:{labels:['يناير','فبراير','مارس','أبريل','مايو','يونيو','يوليو','أغسطس','سبتمبر','أكتوبر','نوفمبر','ديسمبر'],
datasets:[{label:'إيرادات',data:<?= json_encode($rev) ?>,borderColor:'#198754'},{label:'تبرعات',data:<?= json_encode($don) ?>,borderColor:'#0dcaf0'},{label:'مصروفات',data:<?= json_encode($exp) ?>,borderColor:'#dc3545'}]},
options:{plugins:{title:{display:true,text:'الحركة الشهرية لسنة <?= $y ?>'}}}});
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
