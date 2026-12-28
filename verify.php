<?php
require __DIR__ . '/includes/init.php';
$code = strtoupper(preg_replace('/[^A-Za-z0-9-]/', '', $_GET['c'] ?? ''));
$c = null;
if ($code !== '') {
    $q = $pdo->prepare('SELECT c.serial, c.type, c.title, c.status, c.issue_date, s.name sname, u.name issuer FROM certificates c JOIN students s ON s.id=c.student_id LEFT JOIN users u ON u.id=c.issuer_id WHERE c.serial=?');
    $q->execute([$code]);
    $c = $q->fetch();
}
?>
<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>التحقق من شهادة</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700&display=swap" rel="stylesheet">
<style>body{font-family:'Cairo',sans-serif;background:#f3f6f4}</style></head>
<body><div class="container py-5" style="max-width:560px">
<div class="card shadow-sm"><div class="card-header text-white fw-bold" style="background:#1b5e4b">التحقق من صحة شهادة — <?= e(cert_org()) ?></div><div class="card-body">
<form class="d-flex gap-2 mb-3"><input name="c" class="form-control" dir="ltr" placeholder="رقم الشهادة HQ-26-XXXXXX" value="<?= e($code) ?>"><button class="btn btn-success">تحقق</button></form>
<?php if ($code === ''): ?><p class="text-muted mb-0">أدخل رقم الشهادة أو امسح رمز QR الموجود عليها.</p>
<?php elseif (!$c): ?><div class="alert alert-danger mb-0"><b>غير موجودة.</b> لا توجد شهادة بهذا الرقم في سجلاتنا.</div>
<?php elseif ($c['status'] === 'issued'): ?>
  <div class="alert alert-success"><b>شهادة صحيحة ومعتمدة ✔</b></div>
  <p class="mb-1"><b>النوع:</b> <?= e(cert_types()[$c['type']] ?? '') ?></p>
  <p class="mb-1"><b>العنوان:</b> <?= e($c['title']) ?></p>
  <p class="mb-1"><b>الاسم:</b> <?= e($c['sname']) ?></p>
  <p class="mb-1"><b>تاريخ الإصدار:</b> <?= e($c['issue_date']) ?></p>
  <p class="mb-0"><b>المُصدِر:</b> <?= e($c['issuer']) ?></p>
<?php elseif ($c['status'] === 'revoked'): ?><div class="alert alert-warning mb-0"><b>هذه الشهادة ملغاة</b> ولم تعد معتمدة.</div>
<?php else: ?><div class="alert alert-secondary mb-0">هذه الشهادة لم تُعتمد بعد.</div><?php endif; ?>
</div></div></div></body></html>
