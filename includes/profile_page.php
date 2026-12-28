<?php
require_login();
$me = $_SESSION['user'];
$isAdmin = $me['role'] === 'admin';
$id = ($isAdmin && isset($_GET['id'])) ? (int)$_GET['id'] : (int)$me['id'];
$own = $id === (int)$me['id'];
$q = $pdo->prepare('SELECT id,name,username,role,phone,email,photo,bio,signature,password,student_id,created_at FROM users WHERE id=?');
$q->execute([$id]);
$u = $q->fetch();
if (!$u) { http_response_code(404); die('المستخدم غير موجود'); }
$self = 'profile.php' . ($own ? '' : '?id=' . $id);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    try {
        if (($_POST['action'] ?? '') === 'profile') {
            $name = trim($_POST['name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            if ($name === '') throw new Exception('الاسم مطلوب');
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new Exception('البريد الإلكتروني غير صحيح');
            if ($phone !== '' && !preg_match('/^[0-9+\s-]{6,20}$/', $phone)) throw new Exception('رقم الهاتف غير صحيح');
            $old = $u['photo']; $photo = $old;
            if (!empty($_POST['remove_photo'])) $photo = null;
            $new = save_photo('photo');
            if ($new !== null) $photo = $new;
            $oldSig = $u['signature']; $sig = $oldSig;
            if (in_array($u['role'], ['teacher', 'admin'], true)) {
                if (!empty($_POST['remove_sig'])) $sig = null;
                $ns = save_image('sig', 'signatures', 1048576);
                if ($ns !== null) $sig = $ns;
            }
            $pdo->prepare('UPDATE users SET name=?, phone=?, email=?, bio=?, photo=?, signature=? WHERE id=?')
                ->execute([$name, $phone ?: null, $email ?: null, trim($_POST['bio'] ?? '') ?: null, $photo, $sig, $id]);
            if ($oldSig && $oldSig !== $sig) delete_upload('signatures', $oldSig);
            if ($u['role'] === 'student' && $u['student_id']) $pdo->prepare('UPDATE students SET photo=? WHERE id=?')->execute([$photo, $u['student_id']]);
            if ($old && $old !== $photo) release_photo($old);
            if ($own) $_SESSION['user']['name'] = $name;
            flash('تم حفظ البروفايل');
        } elseif (($_POST['action'] ?? '') === 'password') {
            $new = $_POST['new_password'] ?? '';
            if (strlen($new) < 6) throw new Exception('كلمة المرور الجديدة 6 أحرف على الأقل');
            if ($new !== ($_POST['confirm_password'] ?? '')) throw new Exception('تأكيد كلمة المرور غير مطابق');
            if ($own && !password_verify($_POST['current_password'] ?? '', $u['password'])) throw new Exception('كلمة المرور الحالية غير صحيحة');
            $pdo->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($new, PASSWORD_DEFAULT), $id]);
            flash('تم تغيير كلمة المرور');
        }
    } catch (Exception $ex) { flash($ex->getMessage(), 'danger'); }
    redirect($self);
}

$title = 'البروفايل';
$roleNames = ['admin' => 'مدير النظام', 'teacher' => 'شيخ / معلم', 'accountant' => 'محاسب', 'student' => 'طالب', 'guardian' => 'ولي أمر'];
$stats = []; $children = []; $stInfo = null;
if ($u['role'] === 'teacher' || ($u['role'] === 'admin' && scalar('SELECT COUNT(*) FROM halaqat WHERE teacher_id=?', [$id]) > 0)) {
    $stats[] = ['الحلقات', scalar('SELECT COUNT(*) FROM halaqat WHERE teacher_id=?', [$id])];
    $stats[] = ['الطلاب النشطون', scalar("SELECT COUNT(*) FROM students WHERE status='active' AND halaqa_id IN (SELECT id FROM halaqat WHERE teacher_id=?)", [$id])];
    $stats[] = ['واجبات مطلوبة', scalar("SELECT COUNT(*) FROM assignments WHERE teacher_id=? AND status='مطلوب'", [$id])];
}
if ($u['role'] === 'accountant' || $u['role'] === 'admin') {
    $m = date('Y-m');
    $stats[] = ['إيرادات الشهر', money(scalar("SELECT COALESCE(SUM(amount),0) FROM revenues WHERE DATE_FORMAT(rev_date,'%Y-%m')=?", [$m]))];
    $stats[] = ['مدفوعات بانتظار التأكيد', scalar("SELECT COUNT(*) FROM payments WHERE status='pending'")];
    $stats[] = ['فواتير غير مدفوعة', scalar("SELECT COUNT(*) FROM fees WHERE status='unpaid'")];
}
if ($u['role'] === 'admin') {
    $stats[] = ['المستخدمون', scalar('SELECT COUNT(*) FROM users')];
    $stats[] = ['الطلاب', scalar('SELECT COUNT(*) FROM students')];
}
if ($u['role'] === 'guardian') {
    $c = $pdo->prepare('SELECT s.id, s.name, s.photo FROM guardian_students gs JOIN students s ON s.id=gs.student_id WHERE gs.user_id=? ORDER BY s.name'); $c->execute([$id]); $children = $c->fetchAll();
}
if ($u['role'] === 'student' && $u['student_id']) {
    $c = $pdo->prepare('SELECT s.name, h.name AS halaqa, t.name AS sheikh FROM students s LEFT JOIN halaqat h ON h.id=s.halaqa_id LEFT JOIN users t ON t.id=h.teacher_id WHERE s.id=?'); $c->execute([$u['student_id']]); $stInfo = $c->fetch();
}
include __DIR__ . '/' . ($AREA === 'admin' ? 'header.php' : 'portal_header.php');
?>
<div class="row g-3">
  <div class="col-lg-4">
    <div class="card text-center"><div class="card-body">
      <?= avatar_html($u['photo'], $u['name'], 140, 'mb-3 border border-3 border-success-subtle') ?>
      <h5 class="mb-1"><?= e($u['name']) ?></h5>
      <span class="badge bg-success mb-2"><?= e($roleNames[$u['role']] ?? $u['role']) ?></span>
      <p class="text-muted mb-1">@<?= e($u['username']) ?></p>
      <?php if ($u['phone']): ?><p class="mb-1" dir="ltr"><i class="bi bi-telephone"></i> <?= e($u['phone']) ?></p><?php endif; ?>
      <?php if ($u['email']): ?><p class="mb-1"><i class="bi bi-envelope"></i> <?= e($u['email']) ?></p><?php endif; ?>
      <?php if ($stInfo): ?><p class="mb-1"><b>الحلقة:</b> <?= e($stInfo['halaqa']) ?></p><p class="mb-1"><b>الشيخ:</b> <?= e($stInfo['sheikh']) ?></p><?php endif; ?>
      <?php if ($u['bio']): ?><hr><p class="small text-muted mb-0"><?= nl2br(e($u['bio'])) ?></p><?php endif; ?>
      <hr><small class="text-muted">عضو منذ <?= e(substr($u['created_at'], 0, 10)) ?></small>
      <?php if ($u['role'] === 'teacher' || scalar('SELECT COUNT(*) FROM halaqat WHERE teacher_id=?', [$id])): ?>
        <div class="mt-3"><a class="btn btn-outline-success btn-sm" href="teacher.php?id=<?= (int)$id ?>">صفحة الشيخ (الحصص والحسابات)</a></div>
      <?php endif; ?>
    </div></div>
    <?php if ($stats): ?><div class="card mt-3"><ul class="list-group list-group-flush">
      <?php foreach ($stats as $s): ?><li class="list-group-item d-flex justify-content-between"><span><?= e($s[0]) ?></span><b><?= e($s[1]) ?></b></li><?php endforeach; ?>
    </ul></div><?php endif; ?>
    <?php if ($children): ?><div class="card mt-3"><div class="card-header fw-bold">الأبناء</div><ul class="list-group list-group-flush">
      <?php foreach ($children as $c): ?><li class="list-group-item"><?= avatar_html($c['photo'], $c['name'], 28) ?> <?= e($c['name']) ?></li><?php endforeach; ?>
    </ul></div><?php endif; ?>
  </div>
  <div class="col-lg-8">
    <div class="card mb-3"><div class="card-header fw-bold">بيانات البروفايل</div><div class="card-body">
      <form method="post" enctype="multipart/form-data" class="row g-3">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="profile">
        <div class="col-md-6"><label class="form-label">الاسم</label><input name="name" class="form-control" required value="<?= e($u['name']) ?>"></div>
        <div class="col-md-6"><label class="form-label">الهاتف</label><input name="phone" class="form-control" dir="ltr" value="<?= e($u['phone']) ?>"></div>
        <div class="col-md-6"><label class="form-label">البريد الإلكتروني</label><input name="email" class="form-control" dir="ltr" value="<?= e($u['email']) ?>"></div>
        <div class="col-md-6"><label class="form-label">الصورة الشخصية (JPG/PNG/WEBP حتى 3MB)</label><input type="file" name="photo" class="form-control" accept="image/jpeg,image/png,image/webp">
          <?php if ($u['photo']): ?><div class="form-check mt-1"><input class="form-check-input" type="checkbox" name="remove_photo" value="1" id="rp"><label class="form-check-label" for="rp">حذف الصورة الحالية</label></div><?php endif; ?></div>
        <?php if (in_array($u['role'], ['teacher', 'admin'], true)): ?><div class="col-12"><label class="form-label">صورة التوقيع (تظهر على الشهادات والإجازات التي تصدرها؛ PNG شفاف يُفضّل، حتى 1MB)</label>
          <div class="d-flex align-items-center gap-3"><?php if (upload_url('signatures', $u['signature'])): ?><img src="<?= e(upload_url('signatures', $u['signature'])) ?>" style="height:44px;background:#f4f4f4" alt=""><label class="small"><input type="checkbox" name="remove_sig" value="1"> حذف</label><?php endif; ?><input type="file" name="sig" class="form-control" accept="image/png,image/jpeg,image/webp"></div></div><?php endif; ?>
        <div class="col-12"><label class="form-label">نبذة</label><textarea name="bio" rows="3" class="form-control"><?= e($u['bio']) ?></textarea></div>
        <div class="col-12"><button class="btn btn-success"><i class="bi bi-check-lg"></i> حفظ</button></div>
      </form></div></div>
    <div class="card"><div class="card-header fw-bold">تغيير كلمة المرور</div><div class="card-body">
      <form method="post" class="row g-3" autocomplete="off">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="password">
        <?php if ($own): ?><div class="col-md-4"><label class="form-label">الحالية</label><input type="password" name="current_password" class="form-control" required></div><?php endif; ?>
        <div class="col-md-4"><label class="form-label">الجديدة</label><input type="password" name="new_password" class="form-control" required minlength="6"></div>
        <div class="col-md-4"><label class="form-label">تأكيد الجديدة</label><input type="password" name="confirm_password" class="form-control" required></div>
        <div class="col-12"><button class="btn btn-outline-success">تغيير</button></div>
      </form></div></div>
  </div>
</div>
<?php include __DIR__ . '/footer.php'; ?>
