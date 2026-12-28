<?php
require_login();
$role = $_SESSION['user']['role'];
$can = fn($roles) => $role === 'admin' || in_array($role, $roles, true);
$flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
$roleNames = ['admin' => 'مدير', 'teacher' => 'معلم', 'accountant' => 'محاسب'];
$ph = $pdo->prepare('SELECT photo FROM users WHERE id=?'); $ph->execute([$_SESSION['user']['id']]); $myPhoto = $ph->fetchColumn() ?: null;
?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'نظام الحلقات') ?> - نظام إدارة حلقات التحفيظ</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
<style>
  body{font-family:'Cairo',sans-serif;background:#f4f7f5}
  .navbar{background:#1b5e4b}
  .navbar .nav-link,.navbar-brand{color:#fff!important}
  .navbar .nav-link:hover{color:#f1c40f!important}
  .stat{border-right:5px solid #1b5e4b}
  @media print{.navbar,.no-print{display:none!important}}
</style>
</head>
<body>
<nav class="navbar navbar-expand-xl navbar-dark mb-4">
  <div class="container-fluid">
    <a class="navbar-brand fw-bold" href="index.php"><i class="bi bi-gear-wide-connected text-warning"></i> لوحة إدارة الحلقات</a>
    <button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#nv"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="nv">
      <ul class="navbar-nav me-auto">
        <li class="nav-item"><a class="nav-link" href="index.php">الرئيسية</a></li>
        <?php if (has_perm('teachers_list')): ?><li class="nav-item"><a class="nav-link" href="teachers.php"><i class="bi bi-people"></i> الشيوخ</a></li><?php endif; ?>
        <?php foreach ([['students', 'students.php', 'الطلاب'], ['halaqat', 'halaqat.php', 'الحلقات'], ['lessons', 'lessons.php', 'الحصص'], ['exams', 'exams.php', 'الاختبارات'], ['research', 'research.php', 'الأبحاث']] as $n): if (has_perm($n[0])): ?>
        <li class="nav-item"><a class="nav-link" href="<?= $n[1] ?>"><?= $n[2] ?></a></li>
        <?php endif; endforeach; ?>
        <?php $finOk = array_filter([['revenues', 'revenues.php', 'الإيرادات'], ['expenses', 'expenses.php', 'المصروفات'], ['donations', 'donations.php', 'التبرعات'], ['invoices', 'invoices.php', 'الرسوم والفواتير'], ['payments', 'payments.php', 'المدفوعات'], ['finance', 'finance.php', 'التقرير المالي']], fn($x) => has_perm($x[0])); if ($finOk): ?>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">الحسابات</a>
          <ul class="dropdown-menu">
            <?php foreach ($finOk as $x): ?><li><a class="dropdown-item" href="<?= $x[1] ?>"><?= $x[2] ?></a></li><?php endforeach; ?>
          </ul>
        </li>
        <?php endif; ?>
        <?php if ($can([])): ?>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">المستخدمون</a>
          <ul class="dropdown-menu">
            <li><a class="dropdown-item" href="users.php">الموظفون والشيوخ</a></li>
            <li><a class="dropdown-item" href="portal_accounts.php">حسابات الطلاب وأولياء الأمور</a></li>
            <li><a class="dropdown-item" href="permissions.php">الصلاحيات</a></li>
          </ul>
        </li>
        <?php endif; ?>
        <?php if (can_manage_categories($role)): ?><li class="nav-item"><a class="nav-link" href="categories.php">التصنيفات</a></li><?php endif; ?>
      </ul>
      <a href="profile.php" class="text-white text-decoration-none me-3 d-inline-flex align-items-center gap-2"><?= avatar_html($myPhoto, $_SESSION['user']['name'], 32) ?><span><?= e($_SESSION['user']['name']) ?> (<?= e($roleNames[$role] ?? $role) ?>)</span></a>
      <a class="btn btn-sm btn-outline-light" href="<?= e(root_url()) ?>/logout.php">خروج</a>
    </div>
  </div>
</nav>
<div class="container-fluid px-4 pb-5">
<?php if ($flash): ?><div class="alert alert-<?= e($flash[1]) ?> alert-dismissible"><?= e($flash[0]) ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
