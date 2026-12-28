<?php
require __DIR__ . '/includes/init.php';
$t = preg_replace('/[^a-f0-9]/', '', $_GET['t'] ?? '');
$f = null;
if ($t !== '') {
    $q = $pdo->prepare('SELECT f.*, s.name sname FROM fees f JOIN students s ON s.id=f.student_id WHERE f.token=?');
    $q->execute([$t]);
    $f = $q->fetch();
}
if (!$f) { http_response_code(404); die('<meta charset="utf-8"><p style="font-family:sans-serif;text-align:center;margin-top:3em">رابط الدفع غير صحيح</p>'); }
$self = 'pay.php?t=' . $t;
$manual = manual_methods();
$labels = pay_labels();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $f['status'] === 'unpaid') {
    check_csrf();
    $act = $_POST['action'] ?? '';
    $name = trim($_POST['payer_name'] ?? '');
    $phone = trim($_POST['payer_phone'] ?? '');
    $ins = $pdo->prepare('INSERT INTO payments (fee_id,method,amount,payer_name,payer_phone,reference_no,receipt_file,foreign_amount,foreign_currency) VALUES (?,?,?,?,?,?,?,?,?)');
    try {
        if ($name === '' || !preg_match('/^[0-9+\s-]{8,20}$/', $phone)) throw new Exception('اكتب اسمك ورقم هاتفك بشكل صحيح');
        if ($act === 'paymob' && paymob_enabled()) {
            $ins->execute([$f['id'], 'paymob', $f['amount'], $name, $phone, null, null, null, null]);
            $pid = (int)$pdo->lastInsertId();
            $email = filter_var($_POST['payer_email'] ?? '', FILTER_VALIDATE_EMAIL) ?: 'noreply@' . preg_replace('/^www\./', '', parse_url(base_url(), PHP_URL_HOST) ?: 'example.com');
            try {
                $r = paymob_create_intention($f, $pid, $name, $phone, $email);
                $pdo->prepare('UPDATE payments SET gateway_ref=? WHERE id=?')->execute([$r['order_id'], $pid]);
                redirect($r['url']);
            } catch (Exception $ex) { $pdo->prepare("UPDATE payments SET status='failed' WHERE id=?")->execute([$pid]); throw $ex; }
        } elseif ($act === 'paypal' && paypal_enabled()) {
            $usd = paypal_usd($f['amount']);
            $ins->execute([$f['id'], 'paypal', $f['amount'], $name, $phone, null, null, $usd, pcfg('PAYPAL_CURRENCY') ?: 'USD']);
            $pid = (int)$pdo->lastInsertId();
            try {
                [$oid, $url] = paypal_create_order($pid, $f['title'], $usd, $t);
                $pdo->prepare('UPDATE payments SET gateway_ref=? WHERE id=?')->execute([$oid, $pid]);
                redirect($url);
            } catch (Exception $ex) { $pdo->prepare("UPDATE payments SET status='failed' WHERE id=?")->execute([$pid]); throw $ex; }
        } elseif ($act === 'manual' && isset($manual[$_POST['method'] ?? ''])) {
            $ref = trim($_POST['reference_no'] ?? '');
            if (strlen($ref) < 4) throw new Exception('اكتب رقم العملية أو المرجع الظاهر في رسالة التحويل');
            if (scalar("SELECT COUNT(*) FROM payments WHERE fee_id=? AND status='pending'", [$f['id']]) >= 5) throw new Exception('لديك طلبات قيد المراجعة بالفعل، انتظر تأكيد الإدارة');
            $file = handle_upload('receipt');
            $ins->execute([$f['id'], $_POST['method'], $f['amount'], $name, $phone, $ref, $file, null, null]);
            flash('تم استلام بيانات التحويل، وسيتم تأكيد الدفع بعد مراجعتها إن شاء الله');
            redirect($self);
        } else throw new Exception('وسيلة دفع غير متاحة');
    } catch (Exception $ex) { flash($ex->getMessage(), 'danger'); redirect($self); }
}

$flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
$pays = $pdo->prepare('SELECT * FROM payments WHERE fee_id=? ORDER BY id DESC LIMIT 10'); $pays->execute([$f['id']]); $pays = $pays->fetchAll();
$st = ['pending' => ['قيد المراجعة', 'warning'], 'paid' => ['مدفوعة', 'success'], 'failed' => ['لم تكتمل', 'danger'], 'rejected' => ['مرفوضة', 'danger']];
$sname = implode(' ', array_slice(preg_split('/\s+/', $f['sname']), 0, 2));
?>
<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>سداد الرسوم</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700&display=swap" rel="stylesheet">
<style>body{font-family:'Cairo',sans-serif;background:#f4f7f5}.hd{background:#1b5e4b;color:#fff}</style></head>
<body><div class="container py-4" style="max-width:720px">
<div class="card shadow-sm mb-3"><div class="card-header hd fw-bold">سداد الرسوم - حلقات التحفيظ</div><div class="card-body">
  <?php if ($flash): ?><div class="alert alert-<?= e($flash[1]) ?>"><?= e($flash[0]) ?></div><?php endif; ?>
  <p class="mb-1"><b>الطالب:</b> <?= e($sname) ?></p>
  <p class="mb-1"><b>البيان:</b> <?= e($f['title']) ?></p>
  <p class="mb-1"><b>المبلغ:</b> <span class="fs-4 text-success fw-bold"><?= money($f['amount']) ?></span> جنيه</p>
  <?php if ($f['due_date']): ?><p class="mb-0 text-muted">آخر موعد: <?= e($f['due_date']) ?></p><?php endif; ?>
</div></div>

<?php if ($pays): ?><div class="card mb-3"><div class="card-body py-2"><b>محاولات الدفع:</b>
  <?php foreach ($pays as $p): ?><div class="d-flex justify-content-between border-bottom py-1"><span><?= e($labels[$p['method']] ?? $p['method']) ?> - <?= e($p['created_at']) ?></span><span class="badge bg-<?= $st[$p['status']][1] ?? 'secondary' ?>"><?= e($st[$p['status']][0] ?? $p['status']) ?></span></div><?php endforeach; ?>
</div></div><?php endif; ?>

<?php if ($f['status'] === 'paid'): ?>
  <div class="alert alert-success text-center fs-5">تم سداد هذه الرسوم، جزاكم الله خيراً ✔</div>
<?php elseif ($f['status'] === 'cancelled'): ?>
  <div class="alert alert-secondary text-center">هذه الفاتورة ملغاة</div>
<?php else: ?>
<div class="card shadow-sm mb-3"><div class="card-body">
  <h6 class="mb-3">بيانات الدافع</h6>
  <div class="row g-2 mb-2">
    <div class="col-md-6"><input id="pn" class="form-control" placeholder="الاسم" required></div>
    <div class="col-md-6"><input id="pp" class="form-control" placeholder="رقم الهاتف" required></div>
  </div>
</div></div>

<?php if (paymob_enabled() || paypal_enabled()): ?>
<div class="card shadow-sm mb-3"><div class="card-body"><h6>الدفع الإلكتروني الفوري</h6>
  <div class="d-flex flex-wrap gap-2">
  <?php if (paymob_enabled()): ?>
    <form method="post" class="payform"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="paymob">
      <input type="hidden" name="payer_name"><input type="hidden" name="payer_phone">
      <button class="btn btn-success">بطاقة بنكية / فودافون كاش / محافظ إلكترونية</button></form>
  <?php endif; ?>
  <?php if (paypal_enabled()): ?>
    <form method="post" class="payform"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="paypal">
      <input type="hidden" name="payer_name"><input type="hidden" name="payer_phone">
      <button class="btn btn-primary">PayPal (<?= number_format(paypal_usd($f['amount']), 2) ?> <?= e(pcfg('PAYPAL_CURRENCY') ?: 'USD') ?>)</button></form>
  <?php endif; ?>
  </div></div></div>
<?php endif; ?>

<?php if ($manual): ?>
<div class="card shadow-sm mb-3"><div class="card-body"><h6>التحويل اليدوي (محافظ / إنستا باي / بنك)</h6>
  <p class="text-muted small">حوّل المبلغ إلى أحد الحسابات التالية ثم أدخل رقم العملية وارفع صورة الإيصال:</p>
  <form method="post" enctype="multipart/form-data" class="payform">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="manual">
    <input type="hidden" name="payer_name"><input type="hidden" name="payer_phone">
    <?php foreach ($manual as $k => $m): ?>
      <div class="form-check border rounded p-2 ps-4 mb-2"><input class="form-check-input" type="radio" name="method" value="<?= e($k) ?>" id="m<?= e($k) ?>" required>
        <label class="form-check-label w-100" for="m<?= e($k) ?>"><b><?= e($labels[$k] ?? $k) ?></b><br><span dir="ltr" class="fs-5"><?= e($m['account']) ?></span><?= !empty($m['holder']) ? ' <small class="text-muted">باسم ' . e($m['holder']) . '</small>' : '' ?></label></div>
    <?php endforeach; ?>
    <div class="row g-2 mt-1">
      <div class="col-md-6"><input name="reference_no" class="form-control" placeholder="رقم العملية / المرجع" required></div>
      <div class="col-md-6"><input type="file" name="receipt" class="form-control" accept=".jpg,.jpeg,.png,.pdf"></div>
    </div>
    <button class="btn btn-success mt-3">إرسال بيانات التحويل</button>
  </form></div></div>
<?php endif; ?>

<?php if (!paymob_enabled() && !paypal_enabled() && !$manual): ?><div class="alert alert-warning">لم يتم تفعيل وسائل دفع بعد، تواصل مع الإدارة.</div><?php endif; ?>
<script>
document.querySelectorAll('.payform').forEach(fm=>fm.addEventListener('submit',ev=>{
  const n=document.getElementById('pn').value.trim(), p=document.getElementById('pp').value.trim();
  if(!n||!p){ev.preventDefault();alert('اكتب الاسم ورقم الهاتف أولاً');return;}
  fm.querySelector('[name=payer_name]').value=n; fm.querySelector('[name=payer_phone]').value=p;
}));
</script>
<?php endif; ?>
</div></body></html>
