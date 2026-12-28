<?php
require_login();
$role = $_SESSION['user']['role'];
if (($role === 'accountant' && !has_perm('teacher_accounts')) || !in_array($role, ['admin', 'teacher', 'accountant'], true)) { http_response_code(403); die('ليس لديك صلاحية للوصول لهذه الصفحة'); }
$tid = $role === 'teacher' ? (int)$_SESSION['user']['id'] : (int)($_GET['id'] ?? 0);
$st = $pdo->prepare('SELECT id,name,photo FROM users WHERE id=?'); $st->execute([$tid]); $T = $st->fetch();
if (!$T) redirect($role === 'teacher' ? 'index.php' : 'teachers.php');
$canAcc = in_array($role, ['admin', 'accountant'], true);
$allTabs = ['overview' => 'نظرة عامة', 'students' => 'الطلاب', 'lessons' => 'الحصص', 'homework' => 'الواجبات', 'exams' => 'الاختبارات', 'certificates' => 'الشهادات', 'isnads' => 'أسانيدي',
    'parents' => 'أولياء الأمور', 'meetings' => 'الاجتماعات (Zoom / Teams)', 'accounts' => 'الحسابات'];
$tabs = $role === 'accountant' ? ['accounts' => $allTabs['accounts']] : $allTabs;
$tab = $_GET['tab'] ?? '';
if (!isset($tabs[$tab])) $tab = array_key_first($tabs);
$base = 'teacher.php?id=' . $tid;
$scope = teacher_scope($tid);
$title = 'صفحة الشيخ ' . $T['name'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $role !== 'accountant' && in_array($_POST['action'] ?? '', ['bulk_assign', 'create_meeting', 'delete_meeting'], true)) {
    check_csrf();
    $act = $_POST['action'];
    $isDate = fn($d) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $d ?? '');
    if ($act === 'bulk_assign') {
        $hid = (int)($_POST['halaqa_id'] ?? 0);
        $ttl = trim($_POST['title'] ?? '');
        if ($ttl !== '' && scalar('SELECT COUNT(*) FROM halaqat WHERE id=? AND teacher_id=?', [$hid, $tid])) {
            $ids = $pdo->prepare("SELECT id FROM students WHERE halaqa_id=? AND status='active'"); $ids->execute([$hid]);
            $ins = $pdo->prepare('INSERT INTO assignments (teacher_id,student_id,title,part_range,assigned_date,due_date) VALUES (?,?,?,?,?,?)');
            $n = 0;
            foreach ($ids->fetchAll(PDO::FETCH_COLUMN) as $sid) {
                $ins->execute([$tid, $sid, $ttl, trim($_POST['part_range'] ?? '') ?: null, date('Y-m-d'), $isDate($_POST['due_date'] ?? '') ? $_POST['due_date'] : null]);
                $n++;
            }
            flash("تم تكليف $n طالب بالواجب");
        } else flash('اختر حلقة واكتب عنوان الواجب', 'danger');
        redirect("$base&tab=homework");
    }
    if ($act === 'delete_meeting') {
        $pdo->prepare('DELETE FROM meetings WHERE id=? AND teacher_id=?')->execute([(int)$_POST['id'], $tid]);
        flash('تم حذف الاجتماع من النظام (لا يُحذف من Zoom/Teams)');
        redirect("$base&tab=meetings");
    }
    if ($act === 'create_meeting') {
        try {
            $plat = $_POST['platform'] ?? 'link';
            $ttl = trim($_POST['title'] ?? '');
            $dt = DateTime::createFromFormat('Y-m-d\TH:i', $_POST['start_at'] ?? '');
            $dur = max(15, min(300, (int)($_POST['duration'] ?? 60)));
            $hid = (int)($_POST['halaqa_id'] ?? 0) ?: null;
            if ($hid && !scalar('SELECT COUNT(*) FROM halaqat WHERE id=? AND teacher_id=?', [$hid, $tid])) $hid = null;
            if ($ttl === '' || !$dt) throw new Exception('أدخل العنوان وموعد البدء');
            if ($plat === 'zoom') {
                if (!zoom_enabled()) throw new Exception('ربط Zoom غير مفعّل، راجع config.integrations.php');
                $r = zoom_create_meeting($ttl, $dt, $dur);
            } elseif ($plat === 'teams') {
                if (!teams_enabled()) throw new Exception('ربط Teams غير مفعّل، راجع config.integrations.php');
                $r = teams_create_meeting($ttl, $dt, $dur);
            } else {
                $u = trim($_POST['join_url'] ?? '');
                if (!filter_var($u, FILTER_VALIDATE_URL) || stripos($u, 'https://') !== 0) throw new Exception('أدخل رابط اجتماع يبدأ بـ https://');
                $r = ['url' => $u, 'id' => null, 'password' => trim($_POST['meeting_password'] ?? '') ?: null];
                $plat = 'link';
            }
            $pdo->prepare('INSERT INTO meetings (teacher_id,halaqa_id,platform,title,start_at,duration,join_url,meeting_password,external_id) VALUES (?,?,?,?,?,?,?,?,?)')
                ->execute([$tid, $hid, $plat, $ttl, $dt->format('Y-m-d H:i:s'), $dur, $r['url'], $r['password'], $r['id']]);
            flash('تم إنشاء الاجتماع');
        } catch (Throwable $ex) { flash($ex->getMessage(), 'danger'); }
        redirect("$base&tab=meetings");
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $role !== 'accountant' && ($_POST['action'] ?? '') === 'create_cert') {
    check_csrf();
    [$okc, $msgc] = cert_teacher_create($tid, $_POST);
    flash($msgc, $okc ? 'success' : 'danger');
    redirect("$base&tab=certificates");
}
include __DIR__ . '/' . ($AREA === 'admin' ? 'header.php' : 'portal_header.php');
$sums = $pdo->prepare('SELECT kind, COALESCE(SUM(amount),0) s FROM teacher_accounts WHERE teacher_id=? GROUP BY kind');
$sums->execute([$tid]);
$acc = ['مستحق' => 0, 'مدفوع' => 0, 'خصم' => 0];
foreach ($sums as $x) $acc[$x['kind']] = (float)$x['s'];
$remaining = $acc['مستحق'] - $acc['مدفوع'] - $acc['خصم'];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
  <h4 class="m-0 d-flex align-items-center gap-2"><?= avatar_html($T['photo'], $T['name'], 48) ?> الشيخ <?= e($T['name']) ?></h4>
  <div class="d-flex gap-2"><?php if ($role !== 'accountant'): ?><a href="profile.php<?= $role === 'admin' ? '?id=' . $tid : '' ?>" class="btn btn-outline-success btn-sm">البروفايل</a><?php endif; ?><?php if ($role !== 'teacher'): ?><a href="teachers.php" class="btn btn-outline-secondary btn-sm">كل الشيوخ</a><?php endif; ?></div>
</div>
<ul class="nav nav-tabs mb-3">
<?php foreach ($tabs as $k => $lbl): ?>
  <li class="nav-item"><a class="nav-link <?= $k === $tab ? 'active' : '' ?>" href="<?= e("$base&tab=$k") ?>"><?= e($lbl) ?></a></li>
<?php endforeach; ?>
</ul>
<?php
$self = "$base&tab=$tab";

if ($tab === 'overview') {
    $nH = scalar('SELECT COUNT(*) FROM halaqat WHERE teacher_id=?', [$tid]);
    $nS = scalar("SELECT COUNT(*) FROM students WHERE status='active' AND halaqa_id IN (SELECT id FROM halaqat WHERE teacher_id=?)", [$tid]);
    $nL = scalar("SELECT COUNT(*) FROM lessons WHERE student_id IN ($scope) AND DATE_FORMAT(lesson_date,'%Y-%m')=?", [date('Y-m')]);
    $avg = scalar("SELECT AVG(score/max_score*100) FROM exams WHERE max_score>0 AND student_id IN ($scope)");
    $hw = scalar("SELECT COUNT(*) FROM assignments WHERE teacher_id=? AND status='مطلوب'", [$tid]);
    $hl = $pdo->prepare('SELECT h.*, (SELECT COUNT(*) FROM students s WHERE s.halaqa_id=h.id AND s.status="active") cnt FROM halaqat h WHERE teacher_id=?'); $hl->execute([$tid]);
    $nm = $pdo->prepare('SELECT * FROM meetings WHERE teacher_id=? AND start_at>=NOW() ORDER BY start_at LIMIT 3'); $nm->execute([$tid]);
    ?>
    <div class="row g-3 mb-4">
    <?php foreach ([['الحلقات', $nH, 'bi-journal-bookmark'], ['الطلاب', $nS, 'bi-people'], ['حصص هذا الشهر', $nL, 'bi-calendar-check'], ['متوسط الاختبارات', $avg !== null ? round($avg, 1) . '%' : '—', 'bi-award'], ['واجبات مطلوبة', $hw, 'bi-pencil-square'], ['المستحق المتبقي', money($remaining), 'bi-cash-coin']] as $c): ?>
      <div class="col-6 col-lg-2"><div class="card stat"><div class="card-body"><div class="text-muted small"><?= $c[0] ?></div><div class="fs-4 fw-bold"><?= e($c[1]) ?></div></div></div></div>
    <?php endforeach; ?>
    </div>
    <div class="row g-3">
      <div class="col-lg-7"><div class="card"><div class="card-header fw-bold">حلقاته</div><table class="table mb-0">
        <thead><tr><th>الحلقة</th><th>المواعيد</th><th>المكان</th><th>الطلاب</th></tr></thead><tbody>
        <?php foreach ($hl as $h): ?><tr><td><?= e($h['name']) ?></td><td><?= e($h['schedule']) ?></td><td><?= e($h['location']) ?></td><td><?= (int)$h['cnt'] ?></td></tr><?php endforeach; ?>
        </tbody></table></div></div>
      <div class="col-lg-5"><div class="card"><div class="card-header fw-bold">اجتماعات قادمة</div><ul class="list-group list-group-flush">
        <?php foreach ($nm as $m): ?><li class="list-group-item d-flex justify-content-between"><span><?= e($m['title']) ?><br><small class="text-muted"><?= e($m['start_at']) ?></small></span><a class="btn btn-sm btn-primary align-self-center" target="_blank" rel="noopener" href="<?= e($m['join_url']) ?>">انضمام</a></li><?php endforeach; ?>
        <?php if (!$nm->rowCount()): ?><li class="list-group-item text-muted">لا توجد اجتماعات قادمة</li><?php endif; ?>
      </ul></div></div>
    </div>
    <?php
}

if ($tab === 'students') {
    $ss = $pdo->prepare('SELECT s.*, h.name hname FROM students s JOIN halaqat h ON h.id=s.halaqa_id WHERE h.teacher_id=? ORDER BY h.name, s.name'); $ss->execute([$tid]); $ss = $ss->fetchAll(); ?>
    <div class="row g-3">
    <?php foreach ($ss as $s): ?>
      <div class="col-6 col-md-4 col-lg-3"><div class="card h-100 text-center"><div class="card-body">
        <?= avatar_html($s['photo'], $s['name'], 64, 'mb-2') ?>
        <div class="fw-bold"><?= e($s['name']) ?></div><div class="small text-muted"><?= e($s['hname']) ?></div>
        <span class="badge bg-<?= $s['status'] === 'active' ? 'success' : 'secondary' ?> mb-2"><?= e(['active' => 'منتظم', 'inactive' => 'منقطع', 'graduated' => 'متخرج'][$s['status']] ?? '') ?></span><br>
        <a class="btn btn-sm btn-outline-success" href="student_view.php?id=<?= (int)$s['id'] ?>">ملف الطالب</a>
      </div></div></div>
    <?php endforeach; if (!$ss): ?><div class="col-12 text-muted">لا يوجد طلاب في حلقاتك بعد.</div><?php endif; ?>
    </div>
    <?php
}
if ($tab === 'lessons') render_crud(cfg_lessons($tid, $self));
if ($tab === 'exams') render_crud(cfg_exams($tid, $self));

if ($tab === 'homework') {
    $hs = $pdo->prepare('SELECT id,name FROM halaqat WHERE teacher_id=?'); $hs->execute([$tid]); $hs = $hs->fetchAll(); ?>
    <div class="card mb-4"><div class="card-header fw-bold">تكليف حلقة كاملة بواجب</div><div class="card-body">
      <form method="post" class="row g-2">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="bulk_assign">
        <div class="col-md-3"><select name="halaqa_id" class="form-select" required><option value="">— الحلقة —</option><?php foreach ($hs as $h): ?><option value="<?= (int)$h['id'] ?>"><?= e($h['name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-3"><input name="title" class="form-control" placeholder="عنوان الواجب" required></div>
        <div class="col-md-3"><input name="part_range" class="form-control" placeholder="المقرر (مثال: سورة الملك 1-15)"></div>
        <div class="col-md-2"><input type="date" name="due_date" class="form-control" title="موعد التسليم"></div>
        <div class="col-md-1"><button class="btn btn-success w-100">تكليف</button></div>
      </form></div></div>
    <?php
    render_crud([
        'table' => 'assignments', 'title' => 'واجبات الطلاب', 'add_label' => 'واجب لطالب',
        'self' => $self, 'own' => "teacher_id=$tid", 'force' => ['teacher_id' => $tid],
        'query' => 'SELECT a.*, s.name AS sname FROM assignments a JOIN students s ON s.id=a.student_id',
        'where' => "a.teacher_id=$tid", 'order' => 'a.assigned_date DESC, a.id DESC',
        'defaults' => ['assigned_date' => date('Y-m-d'), 'status' => 'مطلوب'],
        'fields' => [
            'student_id' => ['label' => 'الطالب', 'type' => 'select', 'required' => true, 'sql' => "SELECT id,name FROM students WHERE id IN ($scope) ORDER BY name"],
            'title' => ['label' => 'الواجب', 'required' => true],
            'part_range' => ['label' => 'المقرر'],
            'assigned_date' => ['label' => 'تاريخ التكليف', 'type' => 'date', 'required' => true],
            'due_date' => ['label' => 'موعد التسليم', 'type' => 'date'],
            'status' => ['label' => 'الحالة', 'type' => 'select', 'options' => opts(['مطلوب', 'تم التسليم', 'لم يسلّم', 'معفى'])],
            'grade' => ['label' => 'التقدير', 'type' => 'select', 'options' => opts(['ممتاز', 'جيد جداً', 'جيد', 'مقبول', 'ضعيف'])],
            'notes' => ['label' => 'ملاحظات', 'type' => 'textarea'],
        ],
        'columns' => ['sname' => 'الطالب', 'title' => 'الواجب', 'part_range' => 'المقرر', 'due_date' => 'التسليم', 'status' => 'الحالة', 'grade' => 'التقدير'],
        'format' => ['status' => function ($v, $r) {
            $late = $v === 'مطلوب' && $r['due_date'] && $r['due_date'] < date('Y-m-d');
            $cls = $late ? 'danger' : ['مطلوب' => 'warning', 'تم التسليم' => 'success', 'لم يسلّم' => 'danger', 'معفى' => 'secondary'][$v] ?? 'secondary';
            return '<span class="badge bg-' . $cls . '">' . e($late ? 'متأخر' : $v) . '</span>';
        }],
    ]);
}

if ($tab === 'parents') {
    $al = $pdo->prepare("SELECT s.id,s.name,s.guardian_name,s.guardian_phone,
      (SELECT COUNT(*) FROM lessons l WHERE l.student_id=s.id AND l.attendance='غائب' AND l.lesson_date>=DATE_SUB(CURDATE(),INTERVAL 30 DAY)) absences,
      (SELECT COUNT(*) FROM assignments a WHERE a.student_id=s.id AND a.status='مطلوب' AND a.due_date<CURDATE()) late_hw,
      (SELECT MAX(contact_date) FROM parent_followups f WHERE f.student_id=s.id) last_contact
      FROM students s WHERE s.status='active' AND s.id IN ($scope) HAVING absences>=2 OR late_hw>=1 ORDER BY absences DESC, late_hw DESC");
    $al->execute(); $al = $al->fetchAll();
    $waBtn = fn($ph, $txt = '') => $ph ? '<a class="btn btn-sm btn-success" target="_blank" rel="noopener" title="واتساب" href="' . e(wa_link($ph, $txt)) . '"><i class="bi bi-whatsapp"></i></a> <a class="btn btn-sm btn-outline-secondary" title="اتصال" href="tel:' . e($ph) . '"><i class="bi bi-telephone"></i></a> ' : '';
    ?>
    <div class="card mb-4 border-warning"><div class="card-header fw-bold bg-warning-subtle"><i class="bi bi-exclamation-triangle"></i> طلاب يحتاجون متابعة (غياب مرتين أو أكثر خلال 30 يوماً، أو واجب متأخر)</div>
    <div class="table-responsive"><table class="table mb-0 align-middle"><thead><tr><th>الطالب</th><th>ولي الأمر</th><th>غياب</th><th>واجبات متأخرة</th><th>آخر تواصل</th><th></th></tr></thead><tbody>
    <?php foreach ($al as $r): ?><tr><td><?= e($r['name']) ?></td><td><?= e($r['guardian_name']) ?></td><td><?= (int)$r['absences'] ?></td><td><?= (int)$r['late_hw'] ?></td><td><?= e($r['last_contact'] ?: '—') ?></td>
      <td><?= $waBtn($r['guardian_phone'], 'السلام عليكم ورحمة الله، بخصوص الطالب ' . $r['name'] . ' في حلقة التحفيظ') ?></td></tr><?php endforeach; ?>
    <?php if (!$al): ?><tr><td colspan="6" class="text-center text-muted py-3">لا يوجد طلاب يحتاجون متابعة حالياً</td></tr><?php endif; ?>
    </tbody></table></div></div>
    <?php
    render_crud([
        'table' => 'parent_followups', 'title' => 'سجل متابعة أولياء الأمور', 'add_label' => 'تسجيل تواصل',
        'self' => $self, 'own' => "teacher_id=$tid", 'force' => ['teacher_id' => $tid],
        'query' => 'SELECT f.*, s.name AS sname, s.guardian_name, s.guardian_phone FROM parent_followups f JOIN students s ON s.id=f.student_id',
        'where' => "f.teacher_id=$tid", 'order' => 'f.contact_date DESC, f.id DESC',
        'defaults' => ['contact_date' => date('Y-m-d')],
        'fields' => [
            'student_id' => ['label' => 'الطالب', 'type' => 'select', 'required' => true, 'sql' => "SELECT id,name FROM students WHERE id IN ($scope) ORDER BY name"],
            'contact_date' => ['label' => 'تاريخ التواصل', 'type' => 'date', 'required' => true],
            'method' => ['label' => 'وسيلة التواصل', 'type' => 'select', 'options' => opts(['اتصال هاتفي', 'واتساب', 'زيارة / حضوري', 'Zoom', 'Teams'])],
            'subject' => ['label' => 'موضوع التواصل', 'required' => true],
            'result' => ['label' => 'ما تم الاتفاق عليه / رد ولي الأمر', 'type' => 'textarea'],
            'next_date' => ['label' => 'موعد المتابعة القادمة', 'type' => 'date'],
        ],
        'columns' => ['contact_date' => 'التاريخ', 'sname' => 'الطالب', 'guardian_name' => 'ولي الأمر', 'method' => 'الوسيلة', 'subject' => 'الموضوع', 'next_date' => 'المتابعة القادمة'],
        'row_actions' => fn($r) => $waBtn($r['guardian_phone']),
    ]);
}

if ($tab === 'isnads') {
    render_crud([
        'table' => 'isnads', 'title' => 'أسانيدي في القراءات', 'add_label' => 'إضافة سند',
        'self' => $self, 'own' => "teacher_id=$tid", 'force' => ['teacher_id' => $tid],
        'where' => "teacher_id=$tid", 'order' => 'id DESC',
        'fields' => [
            'title' => ['label' => 'عنوان السند (مثال: سندي في رواية حفص عن عاصم)', 'required' => true],
            'riwaya' => ['label' => 'الرواية', 'type' => 'select', 'dyn' => true, 'options' => cat_opts('riwaya')],
            'chain_text' => ['label' => 'السلسلة: سطر لكل راوٍ بدءاً من شيخك صعوداً إلى النبي ﷺ (يمكن كتابة بيان بعد " - ")', 'type' => 'textarea', 'required' => true],
            'notes' => ['label' => 'ملاحظات'],
        ],
        'columns' => ['title' => 'العنوان', 'riwaya' => 'الرواية', 'n' => 'عدد الرواة'],
        'query' => "SELECT *, LENGTH(chain_text)-LENGTH(REPLACE(chain_text,CHAR(10),''))+1 AS n FROM isnads",
    ]);
}
if ($tab === 'certificates') {
    $myStu = $pdo->query("SELECT id,name FROM students WHERE id IN ($scope) ORDER BY name")->fetchAll();
    $isn = $pdo->prepare('SELECT id,title,riwaya FROM isnads WHERE teacher_id=? OR teacher_id IS NULL ORDER BY title'); $isn->execute([$tid]); $isn = $isn->fetchAll();
    $cl = $pdo->prepare("SELECT c.*, s.name sname FROM certificates c JOIN students s ON s.id=c.student_id WHERE c.issuer_id=? OR c.student_id IN ($scope) ORDER BY c.id DESC LIMIT 100"); $cl->execute([$tid]); $cl = $cl->fetchAll();
    $stl = cert_status_labels(); $riw = cat_opts('riwaya'); $ctl = cat_opts('cert_title'); ?>
    <div class="row g-3 mb-4">
      <div class="col-lg-6"><div class="card h-100"><div class="card-header fw-bold"><i class="bi bi-award"></i> شهادة تقدير (تُعتمد فوراً)</div><div class="card-body">
        <form method="post" class="row g-2"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="create_cert"><input type="hidden" name="type" value="appreciation">
          <div class="col-md-6"><select name="student_id" class="form-select" required><option value="">— الطالب —</option><?php foreach ($myStu as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
          <div class="col-md-6"><input name="title" list="ctl" class="form-control" placeholder="عنوان الشهادة (شهادة تقدير)"><datalist id="ctl"><?php foreach ($ctl as $x): ?><option value="<?= e($x) ?>"><?php endforeach; ?></datalist></div>
          <div class="col-12"><textarea name="body" rows="2" class="form-control" placeholder="نص الشهادة (اتركه فارغاً للنص الجاهز)"></textarea></div>
          <div class="col-md-6"><select name="style" class="form-select"><?php foreach (cert_styles() as $k => $l): ?><option value="<?= $k ?>"><?= e($l) ?></option><?php endforeach; ?></select></div>
          <div class="col-md-6"><input type="date" name="issue_date" class="form-control" value="<?= date('Y-m-d') ?>"></div>
          <div class="col-12"><label class="small"><input type="checkbox" name="sign_supervisor" value="1"> إضافة توقيع <?= e(setting('org_supervisor_title', 'مشرف القراءات')) ?></label></div>
          <div class="col-12"><button class="btn btn-success">إصدار الشهادة</button></div>
        </form></div></div></div>
      <div class="col-lg-6"><div class="card h-100"><div class="card-header fw-bold"><i class="bi bi-patch-check"></i> طلب إجازة بالسند (تنتظر اعتماد المدير)</div><div class="card-body">
        <?php if (!$isn): ?><div class="alert alert-warning py-2">أضف سنداً أولاً من تبويب «أسانيدي».</div><?php endif; ?>
        <form method="post" class="row g-2"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="create_cert"><input type="hidden" name="type" value="ijazah">
          <div class="col-md-6"><select name="student_id" class="form-select" required><option value="">— الطالب —</option><?php foreach ($myStu as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
          <div class="col-md-6"><select name="riwaya" class="form-select" required><option value="">— الرواية —</option><?php foreach ($riw as $x): ?><option value="<?= e($x) ?>"><?= e($x) ?></option><?php endforeach; ?></select></div>
          <div class="col-md-6"><select name="recitation_mode" class="form-select"><?php foreach (cert_modes() as $m): ?><option value="<?= e($m) ?>"><?= e($m) ?></option><?php endforeach; ?></select></div>
          <div class="col-md-6"><input name="scope" class="form-control" placeholder="المقدار (القرآن الكريم كاملاً)"></div>
          <div class="col-md-8"><select name="isnad_id" class="form-select" required><option value="">— السند —</option><?php foreach ($isn as $x): ?><option value="<?= (int)$x['id'] ?>"><?= e($x['title']) ?></option><?php endforeach; ?></select></div>
          <div class="col-md-4"><select name="style" class="form-select"><?php foreach (cert_styles() as $k => $l): ?><option value="<?= $k ?>"><?= e($l) ?></option><?php endforeach; ?></select></div>
          <div class="col-12"><label class="small"><input type="checkbox" name="sign_supervisor" value="1"> إضافة توقيع <?= e(setting('org_supervisor_title', 'مشرف القراءات')) ?></label></div>
          <div class="col-12"><button class="btn btn-success" <?= $isn ? '' : 'disabled' ?>>إرسال الطلب</button></div>
        </form></div></div></div>
    </div>
    <div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
      <thead class="table-light"><tr><th>الطالب</th><th>النوع</th><th>العنوان</th><th>التاريخ</th><th>الحالة</th><th></th></tr></thead><tbody>
      <?php foreach ($cl as $c): ?><tr><td><?= e($c['sname']) ?></td><td><?= e(cert_types()[$c['type']] ?? '') ?></td><td><?= e($c['title']) ?></td><td><?= e($c['issue_date']) ?></td>
        <td><span class="badge bg-<?= $stl[$c['status']][1] ?>"><?= e($stl[$c['status']][0]) ?></span></td>
        <td><a class="btn btn-sm btn-outline-success" target="_blank" href="<?= e(root_url()) ?>/certificate.php?id=<?= (int)$c['id'] ?>"><i class="bi bi-printer"></i> عرض / طباعة</a></td></tr><?php endforeach; ?>
      <?php if (!$cl): ?><tr><td colspan="6" class="text-center text-muted py-4">لا توجد شهادات بعد</td></tr><?php endif; ?>
    </tbody></table></div></div>
    <?php
}
if ($tab === 'meetings') {
    $hs = $pdo->prepare('SELECT id,name FROM halaqat WHERE teacher_id=?'); $hs->execute([$tid]); $hs = $hs->fetchAll();
    $ms = $pdo->prepare('SELECT m.*, h.name hname FROM meetings m LEFT JOIN halaqat h ON h.id=m.halaqa_id WHERE m.teacher_id=? ORDER BY m.start_at DESC LIMIT 50'); $ms->execute([$tid]); $ms = $ms->fetchAll();
    ?>
    <div class="card mb-4"><div class="card-header fw-bold">إنشاء اجتماع أونلاين</div><div class="card-body">
      <?php if (!zoom_enabled() && !teams_enabled()): ?><div class="alert alert-info py-2">ربط Zoom وTeams التلقائي غير مفعّل. يمكنك الآن لصق رابط جاهز، أو فعّل الربط من ملف config.integrations.php.</div><?php endif; ?>
      <form method="post" class="row g-2">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="create_meeting">
        <div class="col-md-3"><label class="form-label">المنصة</label><select name="platform" id="plat" class="form-select">
          <option value="zoom" <?= zoom_enabled() ? '' : 'disabled' ?>>Zoom (إنشاء تلقائي)</option>
          <option value="teams" <?= teams_enabled() ? '' : 'disabled' ?>>Microsoft Teams (إنشاء تلقائي)</option>
          <option value="link" <?= (!zoom_enabled() && !teams_enabled()) ? 'selected' : '' ?>>رابط جاهز (أي منصة)</option></select></div>
        <div class="col-md-3"><label class="form-label">العنوان</label><input name="title" class="form-control" required placeholder="حلقة بعد العصر"></div>
        <div class="col-md-3"><label class="form-label">الحلقة</label><select name="halaqa_id" class="form-select"><option value="">— الكل —</option><?php foreach ($hs as $h): ?><option value="<?= (int)$h['id'] ?>"><?= e($h['name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><label class="form-label">موعد البدء</label><input type="datetime-local" name="start_at" class="form-control" required value="<?= date('Y-m-d\T18:00', strtotime('+1 day')) ?>"></div>
        <div class="col-md-1"><label class="form-label">دقيقة</label><input type="number" name="duration" value="60" min="15" max="300" class="form-control"></div>
        <div class="col-md-8 manual"><label class="form-label">رابط الاجتماع</label><input name="join_url" class="form-control" placeholder="https://..."></div>
        <div class="col-md-3 manual"><label class="form-label">كلمة المرور (اختياري)</label><input name="meeting_password" class="form-control"></div>
        <div class="col-12"><button class="btn btn-success"><i class="bi bi-camera-video"></i> إنشاء</button></div>
      </form></div></div>
    <script>
      const pl=document.getElementById('plat');
      const tg=()=>document.querySelectorAll('.manual').forEach(x=>x.style.display=pl.value==='link'?'':'none');
      pl.addEventListener('change',tg);tg();
    </script>
    <div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
      <thead class="table-light"><tr><th>الموعد</th><th>العنوان</th><th>الحلقة</th><th>المنصة</th><th>المدة</th><th></th></tr></thead><tbody>
      <?php foreach ($ms as $m):
        $share = 'موعد الحلقة: ' . $m['title'] . "\nالموعد: " . $m['start_at'] . "\nرابط الانضمام: " . $m['join_url'] . ($m['meeting_password'] ? "\nكلمة المرور: " . $m['meeting_password'] : ''); ?>
        <tr><td><?= e($m['start_at']) ?></td><td><?= e($m['title']) ?></td><td><?= e($m['hname']) ?></td>
        <td><span class="badge bg-<?= ['zoom' => 'primary', 'teams' => 'indigo'][$m['platform']] ?? 'secondary' ?>" style="<?= $m['platform'] === 'teams' ? 'background:#5b5fc7' : '' ?>"><?= e(['zoom' => 'Zoom', 'teams' => 'Teams', 'link' => 'رابط'][$m['platform']] ?? $m['platform']) ?></span></td>
        <td><?= (int)$m['duration'] ?> د</td>
        <td class="text-nowrap">
          <a class="btn btn-sm btn-primary" target="_blank" rel="noopener" href="<?= e($m['join_url']) ?>">انضمام</a>
          <a class="btn btn-sm btn-success" target="_blank" rel="noopener" title="مشاركة عبر واتساب" href="<?= e('https://wa.me/?text=' . rawurlencode($share)) ?>"><i class="bi bi-whatsapp"></i></a>
          <form method="post" class="d-inline" onsubmit="return confirm('حذف الاجتماع من النظام؟')">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete_meeting"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form></td></tr>
      <?php endforeach; if (!$ms): ?><tr><td colspan="6" class="text-center text-muted py-4">لا توجد اجتماعات</td></tr><?php endif; ?>
      </tbody></table></div></div>
    <?php
}

if ($tab === 'accounts') {
    ?>
    <div class="row g-3 mb-4">
      <div class="col-md-3"><div class="card text-bg-success"><div class="card-body">المستحقات<div class="fs-4 fw-bold"><?= money($acc['مستحق']) ?></div></div></div></div>
      <div class="col-md-3"><div class="card text-bg-primary"><div class="card-body">المدفوع<div class="fs-4 fw-bold"><?= money($acc['مدفوع']) ?></div></div></div></div>
      <div class="col-md-3"><div class="card text-bg-warning"><div class="card-body">الخصومات<div class="fs-4 fw-bold"><?= money($acc['خصم']) ?></div></div></div></div>
      <div class="col-md-3"><div class="card text-bg-dark"><div class="card-body">المتبقي له<div class="fs-4 fw-bold"><?= money($remaining) ?></div></div></div></div>
    </div>
    <?php
    if ($canAcc) {
        render_crud([
            'table' => 'teacher_accounts', 'title' => 'حركة حساب الشيخ', 'add_label' => 'إضافة حركة',
            'self' => $self, 'own' => "teacher_id=$tid", 'force' => ['teacher_id' => $tid],
            'where' => "teacher_id=$tid", 'order' => 'entry_date DESC, id DESC',
            'defaults' => ['entry_date' => date('Y-m-d'), 'kind' => 'مستحق'],
            'fields' => [
                'entry_date' => ['label' => 'التاريخ', 'type' => 'date', 'required' => true],
                'kind' => ['label' => 'نوع الحركة', 'type' => 'select', 'required' => true, 'options' => ['مستحق' => 'مستحق (راتب / مكافأة)', 'مدفوع' => 'مدفوع (يُسجَّل تلقائياً في المصروفات)', 'خصم' => 'خصم']],
                'amount' => ['label' => 'المبلغ', 'type' => 'number', 'required' => true],
                'description' => ['label' => 'البيان'],
            ],
            'columns' => ['entry_date' => 'التاريخ', 'kind' => 'النوع', 'description' => 'البيان', 'amount' => 'المبلغ'],
            'after_insert' => function ($v) use ($pdo, $T) {
                if (($v['kind'] ?? '') === 'مدفوع')
                    $pdo->prepare('INSERT INTO expenses (title,category,amount,exp_date,notes) VALUES (?,?,?,?,?)')
                        ->execute(['صرف للشيخ: ' . $T['name'], 'رواتب ومكافآت', $v['amount'], $v['entry_date'], 'مسجّل تلقائياً من حسابات الشيخ']);
            },
        ]);
    } else {
        $rows = $pdo->prepare('SELECT * FROM teacher_accounts WHERE teacher_id=? ORDER BY entry_date DESC, id DESC'); $rows->execute([$tid]); ?>
        <div class="card"><div class="table-responsive"><table class="table mb-0"><thead class="table-light"><tr><th>التاريخ</th><th>النوع</th><th>البيان</th><th>المبلغ</th></tr></thead><tbody>
        <?php foreach ($rows as $r): ?><tr><td><?= e($r['entry_date']) ?></td><td><?= e($r['kind']) ?></td><td><?= e($r['description']) ?></td><td><?= money($r['amount']) ?></td></tr><?php endforeach; ?>
        <?php if (!$rows->rowCount()): ?><tr><td colspan="4" class="text-center text-muted py-3">لا توجد حركات</td></tr><?php endif; ?>
        </tbody></table></div></div>
        <?php
    }
}
include __DIR__ . '/footer.php';
