<?php
require_login();
$role = $_SESSION['user']['role'];
$flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
$ph = $pdo->prepare('SELECT photo FROM users WHERE id=?'); $ph->execute([$_SESSION['user']['id']]); $myPhoto = $ph->fetchColumn() ?: null;
$roleNames = ['teacher' => 'الشيخ', 'student' => 'الطالب', 'guardian' => 'ولي الأمر'];
$navs = [
    'teacher' => [['teacher.php', 'صفحتي', 'bi-person-badge'], ['teacher.php?tab=students', 'طلابي', 'bi-people'], ['teacher.php?tab=meetings', 'اجتماعاتي', 'bi-camera-video'], ['profile.php', 'ملفي', 'bi-person-circle']],
    'student' => [['index.php', 'الرئيسية', 'bi-house'], ['profile.php', 'ملفي', 'bi-person-circle']],
    'guardian' => [['index.php', 'أبنائي', 'bi-people'], ['profile.php', 'ملفي', 'bi-person-circle']],
];
?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'بوابة الحلقات') ?> - بوابة حلقات التحفيظ</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
<style>
  body{font-family:'Cairo',sans-serif;background:#f5f8f6}
  .pnav{background:#fff;border-bottom:3px solid #1b5e4b;box-shadow:0 1px 6px rgba(0,0,0,.06)}
  .pnav .nav-link{color:#1b5e4b;font-weight:600}.pnav .nav-link:hover{color:#c79a00}
  .pnav .navbar-brand{color:#1b5e4b;font-weight:700}
  .stat{border-right:5px solid #1b5e4b}
  @media print{.pnav,.no-print{display:none!important}}
</style>
</head>
<body>
<nav class="navbar navbar-expand-md pnav mb-4">
  <div class="container">
    <a class="navbar-brand" href="index.php"><i class="bi bi-book-half text-warning"></i> بوابة حلقات التحفيظ</a>
    <button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#pn"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="pn">
      <ul class="navbar-nav me-auto">
        <?php foreach ($navs[$role] ?? [] as $n): ?><li class="nav-item"><a class="nav-link" href="<?= e($n[0]) ?>"><i class="bi <?= $n[2] ?>"></i> <?= e($n[1]) ?></a></li><?php endforeach; ?>
      </ul>
      <span class="d-inline-flex align-items-center gap-2 me-3"><?= avatar_html($myPhoto, $_SESSION['user']['name'], 32) ?><span class="text-muted small"><?= e($_SESSION['user']['name']) ?> (<?= e($roleNames[$role] ?? $role) ?>)</span></span>
      <a class="btn btn-sm btn-outline-success" href="<?= e(root_url()) ?>/logout.php">خروج</a>
    </div>
  </div>
</nav>
<div class="container pb-5">
<?php if ($flash): ?><div class="alert alert-<?= e($flash[1]) ?> alert-dismissible"><?= e($flash[0]) ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
