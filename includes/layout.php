<?php
/** تخطيط الشريط الجانبي المشترك بين لوحة الإدارة والواجهة الأمامية */
function admin_nav_groups() {
    $g = ['' => [['index.php', 'لوحة التحكم', 'bi-speedometer2']]];
    $acad = [];
    foreach ([['students', 'students.php', 'الطلاب', 'bi-people'], ['halaqat', 'halaqat.php', 'الحلقات', 'bi-journal-bookmark'], ['lessons', 'lessons.php', 'الحصص', 'bi-calendar-check'], ['exams', 'exams.php', 'الاختبارات', 'bi-award'], ['research', 'research.php', 'الأبحاث', 'bi-file-earmark-text'], ['teachers_list', 'teachers.php', 'الشيوخ', 'bi-person-badge']] as $i)
        if (has_perm($i[0])) $acad[] = [$i[1], $i[2], $i[3]];
    if ($acad) $g['الأكاديمي'] = $acad;
    if (has_perm('certificates')) $g['الشهادات والإجازات'] = [['certificates.php', 'الشهادات والإجازات', 'bi-patch-check'], ['isnads.php', 'الأسانيد', 'bi-diagram-3']];
    $fin = [];
    foreach ([['revenues', 'revenues.php', 'الإيرادات', 'bi-cash-coin'], ['expenses', 'expenses.php', 'المصروفات', 'bi-wallet2'], ['donations', 'donations.php', 'التبرعات', 'bi-heart'], ['invoices', 'invoices.php', 'الرسوم والفواتير', 'bi-receipt'], ['payments', 'payments.php', 'المدفوعات', 'bi-credit-card'], ['finance', 'finance.php', 'التقرير المالي', 'bi-graph-up']] as $i)
        if (has_perm($i[0])) $fin[] = [$i[1], $i[2], $i[3]];
    if ($fin) $g['الحسابات'] = $fin;
    $adm = [];
    if (($_SESSION['user']['role'] ?? '') === 'admin') {
        $adm[] = ['users.php', 'الموظفون والشيوخ', 'bi-person-gear'];
        $adm[] = ['portal_accounts.php', 'حسابات الطلاب وأولياء الأمور', 'bi-person-lines-fill'];
        $adm[] = ['permissions.php', 'الصلاحيات', 'bi-shield-lock'];
    }
    if (can_manage_categories($_SESSION['user']['role'] ?? '')) $adm[] = ['categories.php', 'التصنيفات', 'bi-tags'];
    if ($adm) $g['الإدارة'] = $adm;
    return $g;
}
function portal_nav_groups($role) {
    $navs = [
        'teacher' => [['teacher.php', 'صفحتي', 'bi-person-badge'], ['teacher.php?tab=students', 'طلابي', 'bi-people'], ['teacher.php?tab=lessons', 'الحصص', 'bi-calendar-check'], ['teacher.php?tab=homework', 'الواجبات', 'bi-pencil-square'], ['teacher.php?tab=exams', 'الاختبارات', 'bi-award'], ['teacher.php?tab=certificates', 'الشهادات والإجازات', 'bi-patch-check'], ['teacher.php?tab=isnads', 'أسانيدي', 'bi-diagram-3'], ['teacher.php?tab=parents', 'أولياء الأمور', 'bi-chat-heart'], ['teacher.php?tab=meetings', 'الاجتماعات', 'bi-camera-video'], ['teacher.php?tab=accounts', 'حساباتي', 'bi-cash-coin']],
        'student' => [['index.php', 'الرئيسية', 'bi-house']],
        'guardian' => [['index.php', 'أبنائي', 'bi-people']],
    ];
    return ['' => $navs[$role] ?? []];
}

function layout_open(array $o) {
    $cur = basename($_SERVER['SCRIPT_NAME']);
    $curTab = $_GET['tab'] ?? '';
    $isActive = function ($href) use ($cur, $curTab) {
        $p = explode('?', $href, 2);
        $tab = '';
        if (isset($p[1])) { parse_str($p[1], $q); $tab = $q['tab'] ?? ''; }
        return $p[0] === $cur && $tab === $curTab;
    };
    $profileActive = $cur === 'profile.php';
    ?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($o['title'] ?? '') ?> - <?= e($o['brand']) ?></title>

<!-- <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet"> -->



<link href="../includes/css/bootstrap.rtl.min.css" rel="stylesheet">
<link href="../includes/css/bootstrap-icons.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">


<style>
  :root{--sb1:<?= $o['area'] === 'admin' ? '#103c31' : '#0f4c5c' ?>;--sb2:<?= $o['area'] === 'admin' ? '#1b5e4b' : '#1b6b7a' ?>;--gold:#e0b84c}
  body{font-family:'Cairo',sans-serif;background:#f3f6f4}
  .sb{position:fixed;top:0;bottom:0;right:0;width:272px;background:linear-gradient(180deg,var(--sb1),var(--sb2));color:#fff;z-index:1045;display:flex;flex-direction:column;transition:transform .25s ease}
  .sb-brand{padding:1.1rem 1.2rem;font-weight:700;font-size:1.1rem;border-bottom:1px solid rgba(255,255,255,.12);display:flex;align-items:center;gap:.6rem}
  .sb-brand i{color:var(--gold);font-size:1.5rem}
  .sb-scroll{flex:1;overflow-y:auto;padding:.5rem .7rem}
  .sb-label{font-size:.72rem;color:rgba(255,255,255,.55);letter-spacing:.04em;margin:1rem .6rem .35rem}
  .sb a.sl{display:flex;align-items:center;gap:.7rem;color:rgba(255,255,255,.85);text-decoration:none;padding:.55rem .8rem;border-radius:.6rem;margin-bottom:2px;font-size:.95rem}
  .sb a.sl i{font-size:1.1rem;opacity:.9;width:1.3rem;text-align:center}
  .sb a.sl:hover{background:rgba(255,255,255,.1);color:#fff}
  .sb a.sl.active{background:rgba(255,255,255,.18);color:#fff;font-weight:700;box-shadow:inset -3px 0 0 var(--gold)}
  .sb-user{border-top:1px solid rgba(255,255,255,.12);padding:.8rem 1rem;display:flex;align-items:center;gap:.7rem}
  .sb-user .nm{font-size:.88rem;line-height:1.2;flex:1;min-width:0}.sb-user .nm small{color:rgba(255,255,255,.6)}
  .sb-user a{color:#fff;opacity:.85}.sb-user a:hover{opacity:1}
  .main-wrap{min-height:100vh}
  .topbar-m{background:linear-gradient(90deg,var(--sb1),var(--sb2));color:#fff;padding:.6rem 1rem;position:sticky;top:0;z-index:1030;display:flex;align-items:center;gap:.8rem}
  .topbar-m button{background:none;border:0;color:#fff;font-size:1.6rem;line-height:1}
  .sb-backdrop{display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:1040}
  .content{padding:1.5rem}
  .stat{border-right:5px solid var(--sb2)}
  @media (max-width:991.98px){.sb{transform:translateX(100%)}body.sb-open .sb{transform:none}body.sb-open .sb-backdrop{display:block}}
  @media (min-width:992px){.main-wrap{margin-right:272px}.topbar-m{display:none}.content{padding:1.8rem 2rem}}
  @media print{.sb,.topbar-m,.no-print,.sb-backdrop{display:none!important}.main-wrap{margin:0!important}.content{padding:0}}
</style>
</head>
<body>
<aside class="sb">
  <div class="sb-brand"><?php $lg = upload_url('branding', setting('org_logo', '')); echo $lg ? '<img src="' . e($lg) . '" alt="" style="height:36px;max-width:60px;object-fit:contain">' : '<i class="bi ' . e($o['brand_icon']) . '"></i>'; ?><span><?= e($o['brand']) ?></span></div>
  <div class="sb-scroll">
    <?php foreach ($o['groups'] as $label => $items): if (!$items) continue; ?>
      <?php if ($label !== ''): ?><div class="sb-label"><?= e($label) ?></div><?php endif; ?>
      <?php foreach ($items as $it): ?><a class="sl <?= $isActive($it[0]) ? 'active' : '' ?>" href="<?= e($it[0]) ?>"><i class="bi <?= e($it[2]) ?>"></i><span><?= e($it[1]) ?></span></a><?php endforeach; ?>
    <?php endforeach; ?>
    <div class="sb-label">حسابي</div>
    <a class="sl <?= $profileActive ? 'active' : '' ?>" href="profile.php"><i class="bi bi-person-circle"></i><span>البروفايل</span></a>
    <a class="sl" href="<?= e(root_url()) ?>/logout.php"><i class="bi bi-box-arrow-left"></i><span>تسجيل الخروج</span></a>
  </div>
  <div class="sb-user">
    <?= avatar_html($o['photo'], $o['user_name'], 40, 'border border-2 border-light-subtle') ?>
    <div class="nm"><div class="text-truncate"><?= e($o['user_name']) ?></div><small><?= e($o['role_label']) ?></small></div>
  </div>
</aside>
<div class="sb-backdrop" onclick="document.body.classList.remove('sb-open')"></div>
<div class="main-wrap">
  <div class="topbar-m"><button type="button" aria-label="القائمة" onclick="document.body.classList.add('sb-open')"><i class="bi bi-list"></i></button><span class="fw-bold"><?= e($o['brand']) ?></span></div>
  <div class="content">
<?php if (!empty($o['flash'])): ?><div class="alert alert-<?= e($o['flash'][1]) ?> alert-dismissible"><?= e($o['flash'][0]) ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
<?php
}
