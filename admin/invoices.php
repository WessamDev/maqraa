<?php
require __DIR__ . '/../includes/init.php';
require_perm('invoices');
$title = 'الرسوم والفواتير';
$pdo->exec('UPDATE fees SET token=SHA2(CONCAT(UUID(),id,RAND()),256) WHERE token IS NULL');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['bulk_fees', 'cash_pay'], true)) {
    check_csrf();
    if ($_POST['action'] === 'bulk_fees') {
        $ttl = trim($_POST['title'] ?? ''); $amt = (float)($_POST['amount'] ?? 0); $hid = (int)($_POST['halaqa_id'] ?? 0);
        $due = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_POST['due_date'] ?? '') ? $_POST['due_date'] : null;
        if ($ttl === '' || $amt <= 0) flash('اكتب البيان ومبلغاً صحيحاً', 'danger');
        else {
            $sql = "INSERT INTO fees (student_id,title,amount,due_date) SELECT id,?,?,? FROM students WHERE status='active'" . ($hid ? ' AND halaqa_id=?' : '') . ' AND id NOT IN (SELECT student_id FROM fees WHERE title=?)';
            $p = [$ttl, $amt, $due]; if ($hid) $p[] = $hid; $p[] = $ttl;
            $st = $pdo->prepare($sql); $st->execute($p);
            flash('تم إنشاء ' . $st->rowCount() . ' فاتورة');
        }
    } else {
        $f = $pdo->prepare("SELECT * FROM fees WHERE id=? AND status='unpaid'"); $f->execute([(int)$_POST['id']]); $f = $f->fetch();
        if ($f) {
            $pdo->prepare("INSERT INTO payments (fee_id,method,amount,payer_name) VALUES (?,'cash',?,?)")->execute([$f['id'], $f['amount'], $_SESSION['user']['name']]);
            mark_payment_paid((int)$pdo->lastInsertId());
            flash('تم تسجيل الدفع النقدي وإضافته للإيرادات');
        }
    }
    redirect('invoices.php');
}

include __DIR__ . '/../includes/header.php';
$hs = $pdo->query('SELECT id,name FROM halaqat ORDER BY name')->fetchAll();
?>
<div class="card mb-4"><div class="card-header fw-bold">إنشاء رسوم لمجموعة طلاب دفعة واحدة</div><div class="card-body">
<form method="post" class="row g-2">
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="bulk_fees">
  <div class="col-md-3"><input name="title" class="form-control" placeholder="البيان (مثال: رسوم شهر يناير)" required></div>
  <div class="col-md-2"><input type="number" step="any" min="0" name="amount" class="form-control" placeholder="المبلغ" required></div>
  <div class="col-md-2"><input type="date" name="due_date" class="form-control" title="آخر موعد"></div>
  <div class="col-md-3"><select name="halaqa_id" class="form-select"><option value="">كل الطلاب المنتظمين</option><?php foreach ($hs as $h): ?><option value="<?= (int)$h['id'] ?>">حلقة: <?= e($h['name']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-2"><button class="btn btn-success w-100">إنشاء</button></div>
</form><small class="text-muted">لا تتكرر الفاتورة لنفس الطالب إذا كان لديه فاتورة بنفس البيان.</small></div></div>
<?php
$stl = ['unpaid' => ['غير مدفوع', 'warning'], 'paid' => ['مدفوع', 'success'], 'cancelled' => ['ملغي', 'secondary']];
render_crud([
    'table' => 'fees', 'title' => 'الرسوم والفواتير', 'add_label' => 'فاتورة جديدة',
    'query' => 'SELECT f.*, s.name AS sname, s.guardian_phone FROM fees f JOIN students s ON s.id=f.student_id',
    'order' => 'f.id DESC',
    'fields' => [
        'student_id' => ['label' => 'الطالب', 'type' => 'select', 'required' => true, 'sql' => "SELECT id,name FROM students WHERE status='active' ORDER BY name"],
        'title' => ['label' => 'البيان', 'required' => true],
        'amount' => ['label' => 'المبلغ (جنيه)', 'type' => 'number', 'required' => true],
        'due_date' => ['label' => 'آخر موعد', 'type' => 'date'],
        'status' => ['label' => 'الحالة (تتحدث تلقائياً عند الدفع)', 'type' => 'select', 'options' => ['unpaid' => 'غير مدفوع', 'paid' => 'مدفوع', 'cancelled' => 'ملغي']],
    ],
    'defaults' => ['status' => 'unpaid'],
    'columns' => ['sname' => 'الطالب', 'title' => 'البيان', 'amount' => 'المبلغ', 'due_date' => 'آخر موعد', 'status' => 'الحالة'],
    'format' => ['status' => fn($v) => '<span class="badge bg-' . ($stl[$v][1] ?? 'secondary') . '">' . e($stl[$v][0] ?? $v) . '</span>', 'amount' => fn($v) => money($v)],
    'row_actions' => function ($r) {
        if ($r['status'] !== 'unpaid' || !$r['token']) return '';
        $url = fee_link($r['token']);
        $msg = 'السلام عليكم ورحمة الله، رابط سداد (' . $r['title'] . ') للطالب ' . $r['sname'] . ': ' . $url;
        $o = '<button type="button" class="btn btn-sm btn-outline-secondary" title="نسخ رابط الدفع" onclick="navigator.clipboard.writeText(' . e(json_encode($url)) . ');this.innerText=\'تم\'"><i class="bi bi-link-45deg"></i></button> ';
        if ($r['guardian_phone']) $o .= '<a class="btn btn-sm btn-success" target="_blank" rel="noopener" title="إرسال الرابط واتساب" href="' . e(wa_link($r['guardian_phone'], $msg)) . '"><i class="bi bi-whatsapp"></i></a> ';
        $o .= '<form method="post" class="d-inline" onsubmit="return confirm(\'تسجيل استلام المبلغ نقداً؟\')"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><input type="hidden" name="action" value="cash_pay"><input type="hidden" name="id" value="' . (int)$r['id'] . '"><button class="btn btn-sm btn-outline-success" title="دفع نقدي"><i class="bi bi-cash"></i></button></form> ';
        return $o;
    },
]);
include __DIR__ . '/../includes/footer.php';
