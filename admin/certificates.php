<?php
require __DIR__ . '/../includes/init.php';
require_perm('certificates');
$title = 'الشهادات والإجازات';
$isAdmin = $_SESSION['user']['role'] === 'admin';
$self = 'certificates.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $act = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    try {
        if ($act === 'settings' && $isAdmin) {
            $up = $pdo->prepare('INSERT INTO settings (skey,svalue) VALUES (?,?) ON DUPLICATE KEY UPDATE svalue=VALUES(svalue)');
            $txt = ['org_name' => [150, 'حلقات تحفيظ القرآن الكريم'], 'org_subtitle' => [200, ''], 'org_manager_name' => [120, ''], 'org_manager_title' => [60, 'مدير الحلقة'], 'org_supervisor_name' => [120, ''], 'org_supervisor_title' => [60, 'مشرف القراءات']];
            foreach ($txt as $k => [$max, $def]) $up->execute([$k, mb_substr(trim($_POST[$k] ?? ''), 0, $max) ?: $def]);
            $imgs = ['org_logo' => ['branding', 2 * 1048576, 'logo'], 'org_manager_sig' => ['signatures', 1048576, 'manager_sig'], 'org_supervisor_sig' => ['signatures', 1048576, 'supervisor_sig']];
            foreach ($imgs as $skey => [$dir, $max, $field]) {
                $old = setting($skey, '');
                if (!empty($_POST['rm_' . $field])) { delete_upload($dir, $old); $up->execute([$skey, '']); $old = ''; }
                $new = save_image($field, $dir, $max);
                if ($new !== null) { delete_upload($dir, $old); $up->execute([$skey, $new]); }
            }
            flash('تم حفظ بيانات الجهة والتواقيع');
        } elseif ($act === 'save') {
            cert_save($_POST, $id ?: null);
            flash($id ? 'تم تحديث الشهادة' : 'تم إنشاء الشهادة');
        } elseif ($act === 'issue' && $id) {
            $pdo->prepare("UPDATE certificates SET status='issued', issue_date=COALESCE(issue_date, CURDATE()) WHERE id=?")->execute([$id]);
            flash('تم اعتماد الشهادة');
        } elseif ($act === 'revoke' && $id) {
            $pdo->prepare("UPDATE certificates SET status='revoked' WHERE id=?")->execute([$id]);
            flash('تم إلغاء الشهادة (ستظهر عند التحقق كملغاة)');
        } elseif ($act === 'delete' && $id) {
            $pdo->prepare('DELETE FROM certificates WHERE id=?')->execute([$id]);
            flash('تم حذف الشهادة');
        }
    } catch (Exception $ex) { flash($ex->getMessage(), 'danger'); redirect($self . ($id ? '?edit=' . $id : '')); }
    redirect($self);
}

$edit = null;
if (!empty($_GET['edit'])) { $s = $pdo->prepare('SELECT * FROM certificates WHERE id=?'); $s->execute([(int)$_GET['edit']]); $edit = $s->fetch() ?: null; }
$cur = $edit ?: ['type' => 'appreciation', 'sign_manager' => 1, 'sign_supervisor' => 0, 'status' => 'issued', 'style' => 'classic', 'issue_date' => date('Y-m-d'), 'issuer_id' => $_SESSION['user']['id']];
$fType = isset(cert_types()[$_GET['type'] ?? '']) ? $_GET['type'] : '';
$fStatus = in_array($_GET['status'] ?? '', ['pending', 'issued', 'revoked'], true) ? $_GET['status'] : '';
$w = []; $p = [];
if ($fType) { $w[] = 'c.type=?'; $p[] = $fType; }
if ($fStatus) { $w[] = 'c.status=?'; $p[] = $fStatus; }
$q = $pdo->prepare('SELECT c.*, s.name sname, u.name issuer FROM certificates c JOIN students s ON s.id=c.student_id LEFT JOIN users u ON u.id=c.issuer_id' . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY c.id DESC LIMIT 300');
$q->execute($p); $rows = $q->fetchAll();
$students = $pdo->query('SELECT id,name FROM students ORDER BY name')->fetchAll();
$issuers = $pdo->query("SELECT id,name FROM users WHERE role IN ('teacher','admin') ORDER BY name")->fetchAll();
$isnads = $pdo->query('SELECT id,title,chain_text FROM isnads ORDER BY title')->fetchAll();
$riw = cat_opts('riwaya'); $ctl = cat_opts('cert_title'); $stl = cert_status_labels();
$pendingN = (int)scalar("SELECT COUNT(*) FROM certificates WHERE status='pending'");
include __DIR__ . '/../includes/header.php';
$csrf = '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
$v = fn($k) => e($cur[$k] ?? '');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
  <h4 class="m-0">الشهادات والإجازات <?= $pendingN ? '<span class="badge bg-warning text-dark">' . $pendingN . ' بانتظار الاعتماد</span>' : '' ?></h4>
  <button class="btn btn-success" data-bs-toggle="collapse" data-bs-target="#cform"><i class="bi bi-plus-lg"></i> شهادة جديدة</button>
</div>

<?php if ($isAdmin): $img = fn($k, $d) => upload_url($d, setting($k, '')); ?><details class="card card-body mb-3"><summary class="fw-bold">الجهة والتواقيع التي تظهر على الشهادات (الشعار، مدير الحلقة، مشرف القراءات)</summary>
  <form method="post" enctype="multipart/form-data" class="row g-3 mt-1"><?= $csrf ?><input type="hidden" name="action" value="settings">
    <div class="col-md-6"><label class="form-label">اسم الحلقة / الجهة</label><input name="org_name" class="form-control" value="<?= e(cert_org()) ?>"></div>
    <div class="col-md-6"><label class="form-label">عبارة تحت الاسم (اختياري)</label><input name="org_subtitle" class="form-control" value="<?= e(setting('org_subtitle', '')) ?>"></div>
    <div class="col-12"><label class="form-label">شعار الحلقة (PNG شفاف يُفضّل، حتى 2MB)</label>
      <div class="d-flex align-items-center gap-3"><?php if ($img('org_logo', 'branding')): ?><img src="<?= e($img('org_logo', 'branding')) ?>" style="height:48px" alt=""><label class="small"><input type="checkbox" name="rm_logo" value="1"> حذف</label><?php endif; ?><input type="file" name="logo" class="form-control" accept="image/png,image/jpeg,image/webp"></div></div>
    <?php foreach ([['manager', 'مدير الحلقة', 'org_manager'], ['supervisor', 'مشرف القراءات', 'org_supervisor']] as [$f, $lbl, $k]): ?>
    <div class="col-md-6"><div class="border rounded p-2 h-100"><b><?= $lbl ?></b>
      <div class="row g-2 mt-1"><div class="col-sm-6"><input name="<?= $k ?>_name" class="form-control" placeholder="الاسم" value="<?= e(setting($k . '_name', '')) ?>"></div>
        <div class="col-sm-6"><input name="<?= $k ?>_title" class="form-control" placeholder="المسمى" value="<?= e(setting($k . '_title', $lbl)) ?>"></div>
        <div class="col-12 d-flex align-items-center gap-2"><?php if ($img($k . '_sig', 'signatures')): ?><img src="<?= e($img($k . '_sig', 'signatures')) ?>" style="height:34px;background:#f4f4f4" alt=""><label class="small"><input type="checkbox" name="rm_<?= $f ?>_sig" value="1"> حذف</label><?php endif; ?><input type="file" name="<?= $f ?>_sig" class="form-control form-control-sm" accept="image/png,image/jpeg,image/webp"></div>
        <div class="form-text">صورة التوقيع (PNG بخلفية شفافة يُفضّل، حتى 1MB)</div></div></div></div>
    <?php endforeach; ?>
    <div class="col-12"><button class="btn btn-success">حفظ</button></div></form></details><?php endif; ?>

<div class="collapse <?= $edit ? 'show' : '' ?>" id="cform"><div class="card mb-4"><div class="card-body">
<form method="post" class="row g-3" id="certForm"><?= $csrf ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
  <div class="col-md-3"><label class="form-label">النوع</label><select name="type" id="ctype" class="form-select"><?php foreach (cert_types() as $k => $l): ?><option value="<?= $k ?>" <?= ($cur['type'] ?? '') === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-5"><label class="form-label">الطالب</label><select name="student_id" class="form-select" required><option value="">— اختر —</option><?php foreach ($students as $s): ?><option value="<?= (int)$s['id'] ?>" <?= (int)($cur['student_id'] ?? 0) === (int)$s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-4"><label class="form-label">الشيخ المُجيز / المُصدِر</label><select name="issuer_id" class="form-select"><?php foreach ($issuers as $s): ?><option value="<?= (int)$s['id'] ?>" <?= (int)($cur['issuer_id'] ?? 0) === (int)$s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-5"><label class="form-label">العنوان (اتركه فارغاً للعنوان الجاهز)</label><input name="title" list="ctl" class="form-control" value="<?= $v('title') ?>"><datalist id="ctl"><?php foreach ($ctl as $x): ?><option value="<?= e($x) ?>"><?php endforeach; ?></datalist></div>
  <div class="col-md-3"><label class="form-label">التصميم</label><select name="style" class="form-select"><?php foreach (cert_styles() as $k => $l): ?><option value="<?= $k ?>" <?= ($cur['style'] ?? '') === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-2"><label class="form-label">التاريخ</label><input type="date" name="issue_date" class="form-control" value="<?= $v('issue_date') ?>"></div>
  <div class="col-md-2"><label class="form-label">الحالة</label><select name="status" class="form-select"><?php foreach ($stl as $k => $l): ?><option value="<?= $k ?>" <?= ($cur['status'] ?? '') === $k ? 'selected' : '' ?>><?= e($l[0]) ?></option><?php endforeach; ?></select></div>
  <div id="ijz" class="row g-3 m-0 p-0" style="display:none">
    <div class="col-md-4"><label class="form-label">الرواية</label><select name="riwaya" class="form-select"><option value="">— اختر —</option><?php foreach ($riw as $x): ?><option value="<?= e($x) ?>" <?= ($cur['riwaya'] ?? '') === $x ? 'selected' : '' ?>><?= e($x) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-4"><label class="form-label">طريقة القراءة</label><select name="recitation_mode" class="form-select"><option value="">—</option><?php foreach (cert_modes() as $m): ?><option value="<?= e($m) ?>" <?= ($cur['recitation_mode'] ?? '') === $m ? 'selected' : '' ?>><?= e($m) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-4"><label class="form-label">المقدار</label><input name="scope" class="form-control" placeholder="القرآن الكريم كاملاً" value="<?= $v('scope') ?>"></div>
    <div class="col-md-6"><label class="form-label">استدعاء سند محفوظ</label><select id="isel" class="form-select"><option value="">— اختر لنسخه إلى الحقل أدناه —</option><?php foreach ($isnads as $x): ?><option value="<?= (int)$x['id'] ?>" data-title="<?= e($x['title']) ?>" data-text="<?= e($x['chain_text']) ?>"><?= e($x['title']) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-6"><label class="form-label">عنوان السند</label><input name="isnad_title" id="ititle" class="form-control" value="<?= $v('isnad_title') ?>"></div>
    <div class="col-12"><label class="form-label">السند (سطر لكل راوٍ، من الشيخ المُجيز صعوداً إلى النبي ﷺ)</label><textarea name="isnad_text" id="itext" rows="8" class="form-control"><?= $v('isnad_text') ?></textarea></div>
  </div>
  <div class="col-12 d-flex flex-wrap gap-4"><span class="fw-bold">التواقيع على الشهادة:</span>
    <label><input type="hidden" name="sign_manager" value="0"><input type="checkbox" name="sign_manager" value="1" <?= !empty($cur['sign_manager']) ? 'checked' : '' ?>> <?= e(setting('org_manager_title', 'مدير الحلقة')) ?></label>
    <label><input type="hidden" name="sign_supervisor" value="0"><input type="checkbox" name="sign_supervisor" value="1" <?= !empty($cur['sign_supervisor']) ? 'checked' : '' ?>> <?= e(setting('org_supervisor_title', 'مشرف القراءات')) ?></label>
    <span class="text-muted small">(توقيع الشيخ المُصدِر يظهر دائماً)</span></div>
  <div class="col-12"><label class="form-label">نص الشهادة (اتركه فارغاً لنص جاهز يُبنى تلقائياً)</label><textarea name="body" rows="4" class="form-control"><?= $v('body') ?></textarea></div>
  <div class="col-12 d-flex gap-2"><button class="btn btn-success"><i class="bi bi-check-lg"></i> حفظ</button><a href="<?= $self ?>" class="btn btn-outline-secondary">إلغاء</a></div>
</form></div></div></div>
<script>
const t=document.getElementById('ctype'),ij=document.getElementById('ijz');
const tg=()=>{ij.style.display=t.value==='ijazah'?'':'none'};t.addEventListener('change',tg);tg();
document.getElementById('isel').addEventListener('change',e=>{const o=e.target.selectedOptions[0];if(o&&o.dataset.text){document.getElementById('itext').value=o.dataset.text;document.getElementById('ititle').value=o.dataset.title}});
</script>

<form class="d-flex flex-wrap gap-2 mb-3" method="get">
  <select name="type" class="form-select w-auto" onchange="this.form.submit()"><option value="">كل الأنواع</option><?php foreach (cert_types() as $k => $l): ?><option value="<?= $k ?>" <?= $fType === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
  <select name="status" class="form-select w-auto" onchange="this.form.submit()"><option value="">كل الحالات</option><?php foreach ($stl as $k => $l): ?><option value="<?= $k ?>" <?= $fStatus === $k ? 'selected' : '' ?>><?= e($l[0]) ?></option><?php endforeach; ?></select>
</form>
<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
<thead class="table-light"><tr><th>الرقم</th><th>النوع</th><th>الطالب</th><th>العنوان</th><th>المُصدِر</th><th>التاريخ</th><th>الحالة</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr>
  <td dir="ltr" class="small"><?= e($r['serial']) ?></td>
  <td><span class="badge bg-<?= $r['type'] === 'ijazah' ? 'dark' : 'info' ?>"><?= e(cert_types()[$r['type']] ?? '') ?></span></td>
  <td><?= e($r['sname']) ?></td><td><?= e($r['title']) ?></td><td><?= e($r['issuer']) ?></td><td><?= e($r['issue_date']) ?></td>
  <td><span class="badge bg-<?= $stl[$r['status']][1] ?? 'secondary' ?>"><?= e($stl[$r['status']][0] ?? $r['status']) ?></span></td>
  <td class="text-nowrap">
    <a class="btn btn-sm btn-outline-success" target="_blank" title="عرض / طباعة" href="<?= e(root_url()) ?>/certificate.php?id=<?= (int)$r['id'] ?>"><i class="bi bi-printer"></i></a>
    <a class="btn btn-sm btn-outline-primary" title="تعديل" href="?edit=<?= (int)$r['id'] ?>"><i class="bi bi-pencil"></i></a>
    <?php if ($r['status'] !== 'issued'): ?><form method="post" class="d-inline"><?= $csrf ?><input type="hidden" name="action" value="issue"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-success" title="اعتماد"><i class="bi bi-check2-circle"></i></button></form><?php endif; ?>
    <?php if ($r['status'] === 'issued'): ?><form method="post" class="d-inline" onsubmit="return confirm('إلغاء هذه الشهادة؟')"><?= $csrf ?><input type="hidden" name="action" value="revoke"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-outline-warning" title="إلغاء"><i class="bi bi-slash-circle"></i></button></form><?php endif; ?>
    <form method="post" class="d-inline" onsubmit="return confirm('حذف الشهادة نهائياً؟')"><?= $csrf ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-outline-danger" title="حذف"><i class="bi bi-trash"></i></button></form>
  </td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="8" class="text-center text-muted py-4">لا توجد شهادات</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
