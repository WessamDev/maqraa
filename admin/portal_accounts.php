<?php
require __DIR__ . '/../includes/init.php';
require_role([]);
$title = 'حسابات الطلاب وأولياء الأمور';
$validUser = fn($u) => preg_match('/^[A-Za-z0-9_.-]{3,40}$/', $u);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $act = $_POST['action'] ?? '';
    try {
        if ($act === 'create_student') {
            $sid = (int)($_POST['student_id'] ?? 0);
            $un = trim($_POST['username'] ?? ''); $pw = $_POST['password'] ?? '';
            $name = scalar('SELECT name FROM students WHERE id=?', [$sid]);
            if (!$name) throw new Exception('اختر الطالب');
            if (scalar('SELECT COUNT(*) FROM users WHERE student_id=?', [$sid])) throw new Exception('للطالب حساب بالفعل');
            if (!$validUser($un)) throw new Exception('اسم المستخدم: 3 إلى 40 حرفاً إنجليزياً أو أرقاماً (يسمح بـ . _ -)');
            if (strlen($pw) < 6) throw new Exception('كلمة المرور 6 أحرف على الأقل');
            $photo = scalar('SELECT photo FROM students WHERE id=?', [$sid]);
            $pdo->prepare("INSERT INTO users (name,username,password,role,student_id,photo) VALUES (?,?,?,'student',?,?)")->execute([$name, $un, password_hash($pw, PASSWORD_DEFAULT), $sid, $photo ?: null]);
            flash("تم إنشاء حساب الطالب ($un)");
        } elseif ($act === 'create_guardian') {
            $name = trim($_POST['name'] ?? ''); $un = trim($_POST['username'] ?? ''); $pw = $_POST['password'] ?? '';
            $phone = trim($_POST['phone'] ?? '');
            $kids = array_values(array_unique(array_map('intval', (array)($_POST['students'] ?? []))));
            if ($name === '') throw new Exception('اسم ولي الأمر مطلوب');
            if (!$validUser($un)) throw new Exception('اسم المستخدم: 3 إلى 40 حرفاً إنجليزياً أو أرقاماً (يسمح بـ . _ -)');
            if (strlen($pw) < 6) throw new Exception('كلمة المرور 6 أحرف على الأقل');
            if (!$kids) throw new Exception('اختر ابناً واحداً على الأقل');
            $pdo->beginTransaction();
            $pdo->prepare("INSERT INTO users (name,username,password,role,phone) VALUES (?,?,?,'guardian',?)")->execute([$name, $un, password_hash($pw, PASSWORD_DEFAULT), $phone ?: null]);
            $uid = (int)$pdo->lastInsertId();
            $ins = $pdo->prepare('INSERT IGNORE INTO guardian_students (user_id,student_id) SELECT ?, id FROM students WHERE id=?');
            foreach ($kids as $k) $ins->execute([$uid, $k]);
            $pdo->commit();
            flash("تم إنشاء حساب ولي الأمر ($un) وربطه بـ " . count($kids) . ' من الأبناء');
        } elseif ($act === 'add_link') {
            $pdo->prepare("INSERT IGNORE INTO guardian_students (user_id,student_id) SELECT u.id, s.id FROM users u, students s WHERE u.id=? AND u.role='guardian' AND s.id=?")->execute([(int)$_POST['uid'], (int)$_POST['sid']]);
            flash('تم ربط الطالب');
        } elseif ($act === 'remove_link') {
            $pdo->prepare('DELETE FROM guardian_students WHERE user_id=? AND student_id=?')->execute([(int)$_POST['uid'], (int)$_POST['sid']]);
            flash('تم فك الربط');
        } elseif ($act === 'delete_account') {
            $pdo->prepare("DELETE FROM users WHERE id=? AND role IN ('student','guardian')")->execute([(int)$_POST['uid']]);
            flash('تم حذف الحساب');
        }
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash($ex->getCode() == '23000' ? 'اسم المستخدم مستخدم من قبل، اختر اسماً آخر' : 'تعذر تنفيذ العملية', 'danger');
    } catch (Exception $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash($ex->getMessage(), 'danger');
    }
    redirect('portal_accounts.php');
}

$noAcc = $pdo->query('SELECT s.id, s.name FROM students s WHERE NOT EXISTS (SELECT 1 FROM users u WHERE u.student_id=s.id) ORDER BY s.name')->fetchAll();
$stuAcc = $pdo->query("SELECT u.id, u.username, u.name FROM users u WHERE u.role='student' ORDER BY u.name")->fetchAll();
$allStu = $pdo->query('SELECT id, name FROM students ORDER BY name')->fetchAll();
$guards = $pdo->query("SELECT id, name, username, phone FROM users WHERE role='guardian' ORDER BY name")->fetchAll();
$links = [];
foreach ($pdo->query('SELECT gs.user_id, s.id, s.name FROM guardian_students gs JOIN students s ON s.id=gs.student_id ORDER BY s.name') as $r) $links[$r['user_id']][] = $r;
include __DIR__ . '/../includes/header.php';
$csrf = '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
?>
<h4 class="mb-3">حسابات الطلاب وأولياء الأمور</h4>
<div class="alert alert-light border small">يدخل الطالب وولي الأمر من نفس صفحة الدخول، فيفتح لكل منهما <b>الواجهة الأمامية</b> الخاصة به (وليست لوحة الإدارة).</div>
<div class="row g-3 mb-4">
  <div class="col-lg-6"><div class="card h-100"><div class="card-header fw-bold">إنشاء حساب طالب</div><div class="card-body">
    <form method="post" class="row g-2" autocomplete="off"><?= $csrf ?><input type="hidden" name="action" value="create_student">
      <div class="col-12"><select name="student_id" class="form-select" required><option value="">— اختر طالباً ليس له حساب —</option><?php foreach ($noAcc as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
      <div class="col-md-6"><input name="username" class="form-control" dir="ltr" placeholder="اسم المستخدم (إنجليزي)" required></div>
      <div class="col-md-6"><input name="password" class="form-control" dir="ltr" placeholder="كلمة المرور" required minlength="6"></div>
      <div class="col-12"><button class="btn btn-success">إنشاء حساب الطالب</button></div>
    </form>
  </div></div></div>
  <div class="col-lg-6"><div class="card h-100"><div class="card-header fw-bold">إنشاء حساب ولي أمر</div><div class="card-body">
    <form method="post" class="row g-2" autocomplete="off"><?= $csrf ?><input type="hidden" name="action" value="create_guardian">
      <div class="col-md-6"><input name="name" class="form-control" placeholder="اسم ولي الأمر" required></div>
      <div class="col-md-6"><input name="phone" class="form-control" dir="ltr" placeholder="الهاتف (اختياري)"></div>
      <div class="col-md-6"><input name="username" class="form-control" dir="ltr" placeholder="اسم المستخدم (إنجليزي)" required></div>
      <div class="col-md-6"><input name="password" class="form-control" dir="ltr" placeholder="كلمة المرور" required minlength="6"></div>
      <div class="col-12"><label class="form-label small mb-1">الأبناء (اضغط Ctrl لاختيار أكثر من ابن)</label>
        <select name="students[]" multiple size="5" class="form-select" required><?php foreach ($allStu as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
      <div class="col-12"><button class="btn btn-success">إنشاء حساب ولي الأمر</button></div>
    </form>
  </div></div></div>
</div>

<div class="card mb-4"><div class="card-header fw-bold">أولياء الأمور وأبناؤهم</div><div class="table-responsive"><table class="table align-middle mb-0">
  <thead class="table-light"><tr><th>ولي الأمر</th><th>اسم المستخدم</th><th>الأبناء</th><th>ربط ابن</th><th></th></tr></thead><tbody>
  <?php foreach ($guards as $g): ?><tr>
    <td><?= e($g['name']) ?><br><small class="text-muted" dir="ltr"><?= e($g['phone']) ?></small></td>
    <td dir="ltr"><?= e($g['username']) ?></td>
    <td><?php foreach ($links[$g['id']] ?? [] as $l): ?>
      <form method="post" class="d-inline"><?= $csrf ?><input type="hidden" name="action" value="remove_link"><input type="hidden" name="uid" value="<?= (int)$g['id'] ?>"><input type="hidden" name="sid" value="<?= (int)$l['id'] ?>">
        <span class="badge bg-success-subtle text-success-emphasis border"><?= e($l['name']) ?> <button class="btn-close btn-close-sm ms-1" style="font-size:.5rem" title="فك الربط"></button></span></form>
    <?php endforeach; if (empty($links[$g['id']])): ?><span class="text-muted">—</span><?php endif; ?></td>
    <td><form method="post" class="d-flex gap-1"><?= $csrf ?><input type="hidden" name="action" value="add_link"><input type="hidden" name="uid" value="<?= (int)$g['id'] ?>">
      <select name="sid" class="form-select form-select-sm" style="min-width:130px"><?php foreach ($allStu as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select><button class="btn btn-sm btn-outline-success">ربط</button></form></td>
    <td class="text-nowrap"><a class="btn btn-sm btn-outline-secondary" href="profile.php?id=<?= (int)$g['id'] ?>" title="البروفايل / كلمة المرور"><i class="bi bi-person-circle"></i></a>
      <form method="post" class="d-inline" onsubmit="return confirm('حذف الحساب؟')"><?= $csrf ?><input type="hidden" name="action" value="delete_account"><input type="hidden" name="uid" value="<?= (int)$g['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form></td>
  </tr><?php endforeach; if (!$guards): ?><tr><td colspan="5" class="text-center text-muted py-4">لا توجد حسابات أولياء أمور بعد</td></tr><?php endif; ?>
</tbody></table></div></div>

<div class="card"><div class="card-header fw-bold">حسابات الطلاب</div><div class="table-responsive"><table class="table align-middle mb-0">
  <thead class="table-light"><tr><th>الطالب</th><th>اسم المستخدم</th><th></th></tr></thead><tbody>
  <?php foreach ($stuAcc as $a): ?><tr><td><?= e($a['name']) ?></td><td dir="ltr"><?= e($a['username']) ?></td>
    <td class="text-nowrap"><a class="btn btn-sm btn-outline-secondary" href="profile.php?id=<?= (int)$a['id'] ?>" title="البروفايل / كلمة المرور"><i class="bi bi-person-circle"></i></a>
      <form method="post" class="d-inline" onsubmit="return confirm('حذف الحساب؟')"><?= $csrf ?><input type="hidden" name="action" value="delete_account"><input type="hidden" name="uid" value="<?= (int)$a['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form></td></tr>
  <?php endforeach; if (!$stuAcc): ?><tr><td colspan="3" class="text-center text-muted py-4">لا توجد حسابات طلاب بعد</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
