<?php
require __DIR__ . '/../includes/init.php';
require_role([]);
$title = 'الصلاحيات';
$groups = [
    'الجانب الأكاديمي' => ['students' => 'الطلاب وملفاتهم', 'halaqat' => 'الحلقات', 'lessons' => 'الحصص والحضور', 'exams' => 'الاختبارات', 'research' => 'الأبحاث', 'teachers_list' => 'قائمة الشيوخ'],
    'الجانب المالي' => ['revenues' => 'الإيرادات', 'expenses' => 'المصروفات', 'donations' => 'التبرعات', 'invoices' => 'الرسوم والفواتير', 'payments' => 'المدفوعات (تأكيد/رفض)', 'finance' => 'التقرير المالي ولوحة الأرقام المالية', 'teacher_accounts' => 'حسابات الشيوخ (تسجيل المستحقات والصرف)'],
    'الشهادات' => ['certificates' => 'الشهادات والإجازات والأسانيد (إصدار واعتماد)'],
    'التصنيفات' => ['categories_fin' => 'تصنيفات الإيرادات والمصروفات والتبرعات', 'categories_acad' => 'تصنيفات الاختبارات والحصص'],
];
$roles = ['accountant' => 'المحاسب'];
$na = ['teacher' => ['teacher_accounts'], 'accountant' => ['teacher_page']];   // خيارات لا معنى لها لهذا الدور
$defaults = perm_defaults();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (($_POST['action'] ?? '') === 'reset') {
        $pdo->exec('DELETE FROM role_perms');
        flash('تمت إعادة الصلاحيات للإعدادات الافتراضية');
    } else {
        $up = $pdo->prepare('INSERT INTO role_perms (role,perm,allowed) VALUES (?,?,?) ON DUPLICATE KEY UPDATE allowed=VALUES(allowed)');
        foreach ($roles as $r => $_) foreach ($groups as $g) foreach ($g as $p => $__) {
            if (in_array($p, $na[$r], true) || !isset($_POST['p'][$r][$p])) continue;
            $up->execute([$r, $p, $_POST['p'][$r][$p] === '1' ? 1 : 0]);
        }
        flash('تم حفظ الصلاحيات');
    }
    redirect('permissions.php');
}
include __DIR__ . '/../includes/header.php';
?>
<h4 class="mb-1">صلاحيات المحاسب في لوحة الإدارة</h4>
<p class="text-muted">حدّد ما يستطيع المحاسب فتحه (الشيخ والطالب وولي الأمر يعملون من الواجهة الأمامية وليس من هنا). المدير يملك كل الصلاحيات دائماً ولا يمكن تقييده. التغيير يسري فوراً في القوائم والصفحات.</p>
<form method="post">
<input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
<?php foreach ($groups as $gname => $items): ?>
<div class="card mb-3"><div class="card-header fw-bold"><?= e($gname) ?></div>
<div class="table-responsive"><table class="table align-middle mb-0">
<thead class="table-light"><tr><th>الصفحة / الوظيفة</th><?php foreach ($roles as $rl): ?><th class="text-center" style="width:150px"><?= e($rl) ?></th><?php endforeach; ?></tr></thead><tbody>
<?php foreach ($items as $p => $lbl): ?>
<tr><td><?= e($lbl) ?></td>
<?php foreach ($roles as $r => $_): ?>
  <td class="text-center">
  <?php if (in_array($p, $na[$r], true)): ?><span class="text-muted">—</span>
  <?php else: $on = has_perm($p, $r); ?>
    <input type="hidden" name="p[<?= $r ?>][<?= $p ?>]" value="0">
    <div class="form-check form-switch d-inline-block"><input class="form-check-input" type="checkbox" role="switch" name="p[<?= $r ?>][<?= $p ?>]" value="1" <?= $on ? 'checked' : '' ?>></div>
  <?php endif; ?></td>
<?php endforeach; ?></tr>
<?php endforeach; ?>
</tbody></table></div></div>
<?php endforeach; ?>
<div class="d-flex gap-2"><button class="btn btn-success"><i class="bi bi-check-lg"></i> حفظ الصلاحيات</button></div>
</form>
<form method="post" class="mt-3" onsubmit="return confirm('إعادة كل الصلاحيات للوضع الافتراضي؟')">
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="reset">
  <button class="btn btn-outline-secondary btn-sm">إعادة الإعدادات الافتراضية</button>
</form>
<div class="alert alert-warning mt-3 small">تنبيه: منح المعلم صلاحيات مالية (الفواتير، المدفوعات، حسابات الشيوخ) يتيح له رؤية أرقام مالية حساسة وتأكيد المدفوعات، فامنحها بحذر.</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
