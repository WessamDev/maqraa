<?php
require __DIR__ . '/includes/init.php';
if (scalar('SELECT COUNT(*) FROM users') > 0) redirect('login.php');
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $n = trim($_POST['name'] ?? ''); $u = trim($_POST['username'] ?? ''); $p = $_POST['password'] ?? '';
    if ($n === '' || $u === '' || strlen($p) < 6) $err = 'أكمل الحقول (كلمة المرور 6 أحرف على الأقل)';
    else {
        $pdo->prepare('INSERT INTO users (name,username,password,role) VALUES (?,?,?,"admin")')->execute([$n, $u, password_hash($p, PASSWORD_DEFAULT)]);
        flash('تم إنشاء حساب المدير، سجّل الدخول الآن');
        redirect('login.php');
    }
}
?>
<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>الإعداد الأول</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700&display=swap" rel="stylesheet">
<style>body{font-family:'Cairo',sans-serif;background:#1b5e4b}</style></head>
<body class="d-flex align-items-center justify-content-center min-vh-100">
<div class="card shadow" style="width:420px"><div class="card-body p-4">
<h4 class="text-center mb-3">إنشاء حساب المدير</h4>
<?php if ($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>
<form method="post">
<input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
<div class="mb-3"><label class="form-label">الاسم</label><input name="name" class="form-control" required></div>
<div class="mb-3"><label class="form-label">اسم المستخدم</label><input name="username" class="form-control" required></div>
<div class="mb-3"><label class="form-label">كلمة المرور</label><input type="password" name="password" class="form-control" required></div>
<button class="btn btn-success w-100">إنشاء</button></form></div></div></body></html>
