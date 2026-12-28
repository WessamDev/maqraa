<?php
require __DIR__ . '/includes/init.php';
require_login();
$id = (int)($_GET['id'] ?? 0);
$q = $pdo->prepare('SELECT c.*, s.name sname, h.teacher_id AS hteacher, u.name AS issuer, u.signature AS issuer_sig FROM certificates c JOIN students s ON s.id=c.student_id LEFT JOIN halaqat h ON h.id=s.halaqa_id LEFT JOIN users u ON u.id=c.issuer_id WHERE c.id=?');
$q->execute([$id]);
$c = $q->fetch();
if (!$c) { http_response_code(404); die('الشهادة غير موجودة'); }

$role = $_SESSION['user']['role']; $uid = (int)$_SESSION['user']['id'];
$issued = $c['status'] === 'issued';
if ($role === 'admin') $ok = true;
elseif ($role === 'accountant') $ok = has_perm('certificates');
elseif ($role === 'teacher') $ok = (int)$c['issuer_id'] === $uid || (int)$c['hteacher'] === $uid;
elseif ($role === 'student') $ok = $issued && (int)scalar('SELECT student_id FROM users WHERE id=?', [$uid]) === (int)$c['student_id'];
elseif ($role === 'guardian') $ok = $issued && scalar('SELECT COUNT(*) FROM guardian_students WHERE user_id=? AND student_id=?', [$uid, $c['student_id']]) > 0;
else $ok = false;
if (!$ok) { http_response_code(403); die('ليس لديك صلاحية لعرض هذه الشهادة'); }

$styles = cert_styles();
$style = isset($styles[$_GET['style'] ?? '']) ? $_GET['style'] : $c['style'];
$ij = $c['type'] === 'ijazah';
$lines = $ij ? cert_isnad_lines($c['isnad_text']) : [];
$n = count($lines);
$cols = $n > 24 ? 3 : ($n > 9 ? 2 : 1);
$chainSize = $n > 48 ? '8.5pt' : ($n > 24 ? '10pt' : ($n > 18 ? '11pt' : '12pt'));
$verify = base_url() . '/verify.php?c=' . $c['serial'];
$org = cert_org(); $sub = setting('org_subtitle', '');
$logoUrl = upload_url('branding', setting('org_logo', ''));
$mgr = ['name' => setting('org_manager_name', ''), 'title' => setting('org_manager_title', 'مدير الحلقة'), 'sig' => upload_url('signatures', setting('org_manager_sig', ''))];
$sup = ['name' => setting('org_supervisor_name', ''), 'title' => setting('org_supervisor_title', 'مشرف القراءات'), 'sig' => upload_url('signatures', setting('org_supervisor_sig', ''))];
$issSig = upload_url('signatures', $c['issuer_sig'] ?? '');
$sigBlock = function ($name, $title, $sigUrl) { return '<div class="sg"><div class="simg">' . ($sigUrl ? '<img src="' . e($sigUrl) . '" alt="">' : '') . '</div><div class="ln"></div>' . ($name !== '' ? e($name) . '<br>' : '') . '<small>' . e($title) . '</small></div>'; };
$hijri = '';
if ($c['issue_date'] && class_exists('IntlDateFormatter')) {
    try { $f = new IntlDateFormatter('ar_SA@calendar=islamic-umalqura', IntlDateFormatter::LONG, IntlDateFormatter::NONE, 'Asia/Riyadh', IntlDateFormatter::TRADITIONAL); $hijri = (string)$f->format(strtotime($c['issue_date'])); } catch (Throwable $e) {}
}
$wm = $c['status'] === 'pending' ? 'مسودة غير معتمدة' : ($c['status'] === 'revoked' ? 'ملغاة' : '');
$W = $ij ? 210 : 297; $H = $ij ? 297 : 210;
?>
<!doctype html>
<html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($c['title']) ?> - <?= e($c['sname']) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Aref+Ruqaa:wght@400;700&family=Reem+Kufi:wght@500;700&family=Cairo:wght@400;700&display=swap" rel="stylesheet">
<style>
@page{size:A4 <?= $ij ? 'portrait' : 'landscape' ?>;margin:0}
html,body{margin:0;background:#e6e9e7}
.bar{font-family:'Cairo',sans-serif;background:#fff;padding:.6rem 1rem;display:flex;gap:.5rem;align-items:center;flex-wrap:wrap;box-shadow:0 1px 6px rgba(0,0,0,.1)}
.wrap{padding:14px;overflow:auto}
.sheet{position:relative;margin:0 auto;width:<?= $W ?>mm;height:<?= $H ?>mm;background:var(--bg);color:#2a2a2a;overflow:hidden;box-shadow:0 6px 24px rgba(0,0,0,.25);font-family:'Amiri',serif;box-sizing:border-box}
.st-classic{--c1:#1b5e4b;--c2:#b8892b;--bg:#fffdf5}
.st-royal{--c1:#1c2f5e;--c2:#c9a227;--bg:#fdfcf7}
.st-modern{--c1:#0f766e;--c2:#64748b;--bg:#ffffff}
.pat{position:absolute;inset:0;opacity:.06;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='46' height='46'%3E%3Cpath d='M23 3l5 14 14 6-14 6-5 14-5-14-14-6 14-6z' fill='none' stroke='%23000' stroke-width='1.2'/%3E%3C/svg%3E")}
.f1{position:absolute;inset:6mm;border:2.4mm double var(--c1)}
.f2{position:absolute;inset:11.5mm;border:.35mm solid var(--c2)}
.st-modern .f1{border:.8mm solid var(--c1)}.st-modern .pat{opacity:.035}
.cn{position:absolute;width:6mm;height:6mm;background:var(--c2);transform:rotate(45deg)}
.cn.a{top:3mm;right:3mm}.cn.b{top:3mm;left:3mm}.cn.c{bottom:3mm;right:3mm}.cn.d{bottom:3mm;left:3mm}
.inner{position:absolute;inset:17mm 20mm 33mm;display:flex;flex-direction:column;align-items:center;text-align:center}
.bsm{font-family:'Reem Kufi',sans-serif;color:var(--c2);font-size:<?= $ij ? '15pt' : '17pt' ?>;font-weight:700}
.org{font-family:'Reem Kufi',sans-serif;color:var(--c1);font-size:<?= $ij ? '15pt' : '17pt' ?>;font-weight:700;margin-top:2mm}
.sub{font-size:11pt;color:#666}
.ttl{font-family:'Aref Ruqaa',serif;color:var(--c1);font-weight:700;font-size:<?= $ij ? '28pt' : '42pt' ?>;line-height:1.3;text-wrap:balance;margin:<?= $ij ? '3mm' : '5mm' ?> 0 1mm}
.ttl:after{content:"";display:block;width:60mm;height:.8mm;margin:2mm auto 0;background:linear-gradient(90deg,transparent,var(--c2),transparent)}
.lead{font-size:14pt;color:#555;margin-top:3mm}
.stu{font-family:'Aref Ruqaa',serif;font-size:<?= $ij ? '26pt' : '32pt' ?>;color:#111;margin:1mm 0 2mm;border-bottom:.4mm solid var(--c2);padding:0 12mm}
.bd{font-size:<?= $ij ? '14.5pt' : '19pt' ?>;line-height:<?= $ij ? '1.95' : '2.1' ?>;margin:2mm 4mm 0;max-width:<?= $ij ? '170mm' : '235mm' ?>;<?= $ij ? '' : 'flex:1;display:flex;align-items:center;justify-content:center;' ?>}
.chain-h{font-family:'Reem Kufi',sans-serif;color:var(--c1);font-weight:700;font-size:14pt;margin-top:4mm}
.chain-t{font-size:10.5pt;color:#666;margin-bottom:1mm}
.chainbox{width:100%;flex:1;overflow:hidden;text-align:right}
ol.chain{columns:<?= $cols ?>;column-gap:10mm;margin:1mm 6mm 0;padding:0;font-size:<?= $chainSize ?>;line-height:1.55;list-style:none;counter-reset:ch}
ol.chain li{break-inside:avoid;margin-bottom:.6mm;counter-increment:ch;padding-right:9mm;position:relative}
ol.chain li:before{content:counter(ch, arabic-indic) ".";position:absolute;right:0;color:var(--c2);font-weight:700}
ol.chain .nm{font-weight:700;color:#222}ol.chain .nt{color:#666;font-size:.9em}
.sigs{width:100%;display:flex;justify-content:space-between;align-items:flex-end;margin-top:auto;padding-top:3mm}
.sigs{gap:4mm}.sg{flex:1;max-width:60mm;min-width:0;font-size:13pt}.sg .ln{border-top:.3mm solid #444;margin-bottom:1mm}.sg small{color:#666;font-size:10.5pt}
.simg{height:<?= $ij ? '14mm' : '16mm' ?>;display:flex;align-items:flex-end;justify-content:center;margin-bottom:-.6mm}.simg img{max-height:100%;max-width:100%;mix-blend-mode:multiply}
.seal{flex:none}.logo{height:<?= $ij ? '15mm' : '18mm' ?>;max-width:60mm;object-fit:contain;margin-bottom:1mm}
.seal{width:<?= $ij ? '24mm' : '28mm' ?>;height:<?= $ij ? '24mm' : '28mm' ?>}
.meta{position:absolute;bottom:13.5mm;left:0;right:0;display:flex;align-items:center;justify-content:center;gap:3mm;font-family:'Cairo',sans-serif;font-size:7.5pt;color:#555;direction:ltr;text-align:left}
.meta .qr{width:16mm;height:16mm;flex:none}.meta .qr img,.meta .qr canvas{width:16mm!important;height:16mm!important;display:block}.meta .qr canvas{display:none!important}
.wm{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;font-family:'Reem Kufi',sans-serif;font-size:38mm;font-weight:700;color:rgba(200,30,30,.13);transform:rotate(-24deg);pointer-events:none;z-index:5;white-space:nowrap}
@media screen and (max-width:<?= $ij ? '830' : '1180' ?>px){.sheet{zoom:<?= $ij ? '.5' : '.62' ?>}}
@media print{html,body{background:none}.bar{display:none}.wrap{padding:0;overflow:visible}.sheet{margin:0;box-shadow:none;zoom:1}}
</style></head>
<body>
<div class="bar">
  <button class="btn btn-success btn-sm" onclick="window.print()"><i class="bi bi-printer"></i> طباعة / حفظ PDF</button>
  <span class="small text-muted">اختر «حفظ كـ PDF» من نافذة الطباعة، وفعّل «الرسومات الخلفية».</span>
  <span class="ms-auto d-flex gap-1">
    <?php foreach ($styles as $k => $l): ?><a class="btn btn-sm btn-outline-secondary <?= $k === $style ? 'active' : '' ?>" href="?id=<?= $id ?>&style=<?= $k ?>"><?= e($l) ?></a><?php endforeach; ?>
  </span>
</div>
<div class="wrap">
<div class="sheet st-<?= e($style) ?>">
  <div class="pat"></div><div class="f1"></div><div class="f2"></div><i class="cn a"></i><i class="cn b"></i><i class="cn c"></i><i class="cn d"></i>
  <?php if ($wm): ?><div class="wm"><?= e($wm) ?></div><?php endif; ?>
  <div class="inner">
    <?php if ($logoUrl): ?><img class="logo" src="<?= e($logoUrl) ?>" alt=""><?php endif; ?>
    <div class="bsm">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</div>
    <div class="org"><?= e($org) ?></div>
    <?php if ($sub): ?><div class="sub"><?= e($sub) ?></div><?php endif; ?>
    <div class="ttl"><?= e($c['title']) ?></div>
    <div class="lead"><?= $ij ? 'تُمنح هذه الإجازة إلى' : 'تُمنح هذه الشهادة إلى' ?></div>
    <div class="stu"><?= e($c['sname']) ?></div>
    <p class="bd"><?= nl2br(e($c['body'])) ?></p>
    <?php if ($ij): ?>
      <div class="chain-h">السند المتصل<?= $c['isnad_title'] ? ' — ' . e($c['isnad_title']) : '' ?></div>
      <div class="chain-t"><?= $c['riwaya'] ? 'برواية ' . e($c['riwaya']) . ' ' : '' ?>(من الشيخ المُجيز صعوداً إلى النبي ﷺ)</div>
      <div class="chainbox"><ol class="chain"><?php foreach ($lines as $l): ?><li><span class="nm"><?= e($l[0]) ?></span><?= $l[1] !== '' ? ' <span class="nt">— ' . e($l[1]) . '</span>' : '' ?></li><?php endforeach; ?></ol></div>
    <?php endif; ?>
    <div class="sigs">
      <?= !empty($c['sign_manager']) ? $sigBlock($mgr['name'], $mgr['title'], $mgr['sig']) : '' ?><?= !empty($c['sign_supervisor']) ? $sigBlock($sup['name'], $sup['title'], $sup['sig']) : '' ?>
      <svg class="seal" viewBox="0 0 100 100"><circle cx="50" cy="50" r="47" fill="none" stroke="var(--c2)" stroke-width="3"/><circle cx="50" cy="50" r="40" fill="none" stroke="var(--c1)" stroke-width="1.2" stroke-dasharray="2 2.5"/><path d="M50 18l7 17 18-5-9 16 14 12-18 2-2 18-10-14-10 14-2-18-18-2 14-12-9-16 18 5z" fill="var(--c2)" opacity=".9"/><circle cx="50" cy="50" r="9" fill="var(--bg)" stroke="var(--c1)" stroke-width="1.5"/></svg>
      <?= $sigBlock($c['issuer'] ?: '', $ij ? 'الشيخ المُجيز' : 'المعلم', $issSig) ?>
    </div>
  </div>
  <div class="meta"><div class="qr" id="qr"></div>
    <div><?= e($c['serial']) ?><br><?= $c['issue_date'] ? e(date('Y/m/d', strtotime($c['issue_date']))) : '' ?><?= $hijri ? '<br>' . e($hijri) : '' ?></div></div>
</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
<script>
(function(){var b=document.querySelector('.chainbox'),o=document.querySelector('ol.chain');if(!b||!o)return;
 function fit(){o.style.fontSize='';var s=parseFloat(getComputedStyle(o).fontSize),i=0;while(b.scrollHeight>b.clientHeight+1&&s>6&&i++<60){s-=.3;o.style.fontSize=s+'px';}}
 fit();if(document.fonts&&document.fonts.ready)document.fonts.ready.then(fit);window.addEventListener('load',fit);})();
try{new QRCode(document.getElementById('qr'),{text:<?= json_encode($verify) ?>,width:128,height:128,correctLevel:QRCode.CorrectLevel.M});}catch(e){}</script>
</body></html>
