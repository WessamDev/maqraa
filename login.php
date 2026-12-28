<?php
require __DIR__ . '/includes/init.php';
if (scalar('SELECT COUNT(*) FROM users') == 0) redirect('setup.php');
if (!empty($_SESSION['user'])) redirect(root_url() . '/index.php');
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $s = $pdo->prepare('SELECT * FROM users WHERE username=?');
    $s->execute([trim($_POST['username'] ?? '')]);
    $u = $s->fetch();
    if ($u && password_verify($_POST['password'] ?? '', $u['password'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => $u['id'], 'name' => $u['name'], 'role' => $u['role']];
        redirect(root_url() . '/index.php');
    }
    $err = 'اسم المستخدم أو كلمة المرور غير صحيحة';
}
$flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
?>
<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>تسجيل الدخول</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700&display=swap" rel="stylesheet">
<style>body{font-family:'Cairo',sans-serif;background:#1b5e4b}</style></head>
<body class="d-flex align-items-center justify-content-center min-vh-100">
<div class="card shadow" style="width:400px"><div class="card-body p-4">
<h4 class="text-center mb-1">نظام إدارة حلقات التحفيظ</h4>
<p class="text-center text-muted">تسجيل الدخول</p>
<?php if ($flash): ?><div class="alert alert-success"><?= e($flash[0]) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>
<form method="post">
<input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
<div class="mb-3"><label class="form-label">اسم المستخدم</label><input name="username" class="form-control" required autofocus></div>
<div class="mb-3"><label class="form-label">كلمة المرور</label><input type="password" name="password" class="form-control" required></div>
<button class="btn btn-success w-100">دخول</button></form></div></div></body></html>
