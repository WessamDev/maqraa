<?php
require __DIR__ . '/../includes/init.php';
require_login();
$role = $_SESSION['user']['role'];
if (!can_manage_categories($role)) { http_response_code(403); die('ليس لديك صلاحية للوصول لهذه الصفحة'); }
$isAdmin = $role === 'admin';
$title = 'إدارة التصنيفات';
$kinds = [
    'revenue' => ['تصنيفات الإيرادات', 'revenues', 'category'],
    'expense' => ['تصنيفات المصروفات', 'expenses', 'category'],
    'donation' => ['أنواع التبرعات', 'donations', 'donation_type'],
    'exam' => ['أنواع الاختبارات', 'exams', 'exam_type'],
    'lesson' => ['أنواع الحصص', 'lessons', 'lesson_type'],
    'riwaya' => ['الروايات', 'certificates', 'riwaya'],
    'cert_title' => ['عناوين الشهادات', 'certificates', 'title'],
];
if (!$isAdmin) {
    $okk = [];
    if (has_perm('categories_fin')) $okk = array_merge($okk, ['revenue', 'expense', 'donation']);
    if (has_perm('categories_acad')) $okk = array_merge($okk, ['exam', 'lesson']);
    $kinds = array_intersect_key($kinds, array_flip($okk));
}
$k = $_GET['k'] ?? array_key_first($kinds);
if (!isset($kinds[$k])) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') { http_response_code(403); die('نوع التصنيف غير مسموح'); }
    $k = array_key_first($kinds);
}
[$klabel, $tbl, $col] = $kinds[$k];
$self = 'categories.php?k=' . $k;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $act = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $row = null;
    if ($id) { $s = $pdo->prepare('SELECT * FROM categories WHERE id=? AND kind=?'); $s->execute([$id, $k]); $row = $s->fetch(); }
    try {
        if ($act === 'add') {
            $name = trim($_POST['name'] ?? '');
            if ($name === '' || mb_strlen($name) > 80) throw new Exception('اكتب اسماً صحيحاً (حتى 80 حرفاً)');
            $pdo->prepare('INSERT INTO categories (kind,name,sort_order) VALUES (?,?,?)')->execute([$k, $name, 1 + (int)scalar('SELECT COALESCE(MAX(sort_order),0) FROM categories WHERE kind=?', [$k])]);
            flash('تمت إضافة التصنيف');
        } elseif ($row && $act === 'update') {
            $name = trim($_POST['name'] ?? '');
            if ($name === '') throw new Exception('الاسم مطلوب');
            if ($row['is_system'] && $name !== $row['name']) throw new Exception('هذا تصنيف أساسي يستخدمه النظام ولا يمكن إعادة تسميته');
            $pdo->beginTransaction();
            $pdo->prepare('UPDATE categories SET name=?, sort_order=? WHERE id=?')->execute([$name, (int)($_POST['sort_order'] ?? 0), $id]);
            if ($name !== $row['name']) $pdo->prepare("UPDATE `$tbl` SET `$col`=? WHERE `$col`=?")->execute([$name, $row['name']]);
            $pdo->commit();
            flash('تم الحفظ' . ($name !== $row['name'] ? ' وتحديث السجلات القديمة بالاسم الجديد' : ''));
        } elseif ($row && $act === 'toggle') {
            if ($row['is_system']) throw new Exception('لا يمكن تعطيل تصنيف أساسي');
            $pdo->prepare('UPDATE categories SET is_active=1-is_active WHERE id=?')->execute([$id]);
            flash('تم تغيير حالة التصنيف');
        } elseif ($row && $act === 'delete') {
            if ($row['is_system']) throw new Exception('لا يمكن حذف تصنيف أساسي');
            $n = (int)scalar("SELECT COUNT(*) FROM `$tbl` WHERE `$col`=?", [$row['name']]);
            if ($n > 0) throw new Exception("هذا التصنيف مستخدم في $n سجل. عطّله بدلاً من حذفه");
            $pdo->prepare('DELETE FROM categories WHERE id=?')->execute([$id]);
            flash('تم حذف التصنيف');
        }
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash($ex->getCode() == '23000' ? 'هذا الاسم موجود بالفعل' : 'تعذر تنفيذ العملية', 'danger');
    } catch (Exception $ex) { flash($ex->getMessage(), 'danger'); }
    redirect($self);
}

$rows = $pdo->prepare('SELECT * FROM categories WHERE kind=? ORDER BY sort_order, id'); $rows->execute([$k]); $rows = $rows->fetchAll();
include __DIR__ . '/../includes/header.php';
?>
<h4 class="mb-3">إدارة التصنيفات</h4>
<?php if ($isAdmin): ?><div class="alert alert-light border py-2">من يستطيع إدارة التصنيفات يحدده المدير من <a href="permissions.php">شاشة الصلاحيات</a>.</div><?php else: ?><div class="alert alert-info py-2">تظهر لك أنواع التصنيفات التي منحك المدير صلاحية إدارتها فقط.</div><?php endif; ?>
<ul class="nav nav-pills mb-3">
<?php foreach ($kinds as $kk => $kv): ?><li class="nav-item"><a class="nav-link <?= $kk === $k ? 'active bg-success' : 'text-success' ?>" href="categories.php?k=<?= $kk ?>"><?= e($kv[0]) ?></a></li><?php endforeach; ?>
</ul>
<div class="card mb-3"><div class="card-body">
  <form method="post" class="row g-2">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="add">
    <div class="col-md-6"><input name="name" class="form-control" placeholder="اسم تصنيف جديد ضمن: <?= e($klabel) ?>" required maxlength="80"></div>
    <div class="col-auto"><button class="btn btn-success"><i class="bi bi-plus-lg"></i> إضافة</button></div>
  </form>
</div></div>
<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
<thead class="table-light"><tr><th>الاسم</th><th style="width:90px">الترتيب</th><th>الاستخدام</th><th>الحالة</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r):
  $n = (int)scalar("SELECT COUNT(*) FROM `$tbl` WHERE `$col`=?", [$r['name']]); ?>
<tr>
  <form method="post" id="f<?= (int)$r['id'] ?>"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"></form>
  <td><input form="f<?= (int)$r['id'] ?>" name="name" class="form-control form-control-sm" value="<?= e($r['name']) ?>" <?= $r['is_system'] ? 'readonly' : '' ?> maxlength="80">
    <?= $r['is_system'] ? '<small class="text-muted">تصنيف أساسي يستخدمه النظام</small>' : '' ?></td>
  <td><input form="f<?= (int)$r['id'] ?>" type="number" name="sort_order" class="form-control form-control-sm" value="<?= (int)$r['sort_order'] ?>"></td>
  <td><?= $n ?> سجل</td>
  <td><span class="badge bg-<?= $r['is_active'] ? 'success' : 'secondary' ?>"><?= $r['is_active'] ? 'مفعّل' : 'معطّل' ?></span></td>
  <td class="text-nowrap">
    <button form="f<?= (int)$r['id'] ?>" class="btn btn-sm btn-outline-primary" title="حفظ"><i class="bi bi-check-lg"></i></button>
    <?php if (!$r['is_system']): ?>
    <form method="post" class="d-inline"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-outline-warning" title="تفعيل / تعطيل"><i class="bi bi-toggle-<?= $r['is_active'] ? 'on' : 'off' ?>"></i></button></form>
    <form method="post" class="d-inline" onsubmit="return confirm('حذف التصنيف؟')"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-outline-danger" title="حذف"><i class="bi bi-trash"></i></button></form>
    <?php endif; ?></td>
</tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="5" class="text-center text-muted py-4">لا توجد تصنيفات</td></tr><?php endif; ?>
</tbody></table></div></div>
<p class="text-muted small mt-2">إعادة تسمية تصنيف تُحدّث السجلات القديمة تلقائياً. التصنيف المستخدم لا يُحذف بل يُعطَّل فيختفي من القوائم الجديدة وتبقى السجلات القديمة كما هي.</p>
<?php include __DIR__ . '/../includes/footer.php'; ?>
