<?php
function student_photo_post(array $st, $canEdit, $back) {
    global $pdo;
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_POST['action'] ?? '') !== 'photo') return;
    check_csrf();
    try {
        if (!$canEdit) throw new Exception('غير مسموح بتغيير الصورة');
        $old = $st['photo']; $photo = $old;
        if (!empty($_POST['remove_photo'])) $photo = null;
        $new = save_photo('photo');
        if ($new !== null) $photo = $new;
        $pdo->prepare('UPDATE students SET photo=? WHERE id=?')->execute([$photo, $st['id']]);
        $pdo->prepare('UPDATE users SET photo=? WHERE student_id=?')->execute([$photo, $st['id']]);
        if ($old && $old !== $photo) release_photo($old);
        flash('تم تحديث صورة الطالب');
    } catch (Exception $ex) { flash($ex->getMessage(), 'danger'); }
    redirect($back);
}

/** يعرض ملف الطالب. الخيارات: edit_photo, followups, fees, pay, back */
function render_student_page(array $st, array $o) {
    global $pdo;
    $id = (int)$st['id'];
    $q = function ($sql, $p = null) use ($pdo, $id) { $x = $pdo->prepare($sql); $x->execute($p ?? [$id]); return $x->fetchAll(); };
    $lessons = $q('SELECT * FROM lessons WHERE student_id=? ORDER BY lesson_date DESC LIMIT 30');
    $exams = $q('SELECT * FROM exams WHERE student_id=? ORDER BY exam_date DESC');
    $hw = $q('SELECT * FROM assignments WHERE student_id=? ORDER BY assigned_date DESC LIMIT 20');
    $fol = !empty($o['followups']) ? $q('SELECT * FROM parent_followups WHERE student_id=? ORDER BY contact_date DESC LIMIT 10') : [];
    $fees = !empty($o['fees']) ? $q('SELECT * FROM fees WHERE student_id=? ORDER BY id DESC LIMIT 12') : [];
    $tid = $st['teacher_id'] ?? null;
    $sheikh = $tid ? scalar('SELECT name FROM users WHERE id=?', [$tid]) : '';
    $meet = $q("SELECT m.*, h.name hname FROM meetings m LEFT JOIN halaqat h ON h.id=m.halaqa_id WHERE m.start_at >= DATE_SUB(NOW(), INTERVAL 1 DAY) AND (m.halaqa_id=? OR (m.halaqa_id IS NULL AND m.teacher_id=?)) ORDER BY m.start_at LIMIT 8", [$st['halaqa_id'] ?: 0, $tid ?: 0]);
    $certs = $q("SELECT id,title,type,issue_date FROM certificates WHERE student_id=? AND status='issued' ORDER BY issue_date DESC, id DESC");
    $att = scalar("SELECT COUNT(*) FROM lessons WHERE student_id=? AND attendance IN ('حاضر','متأخر')", [$id]);
    $tot = scalar('SELECT COUNT(*) FROM lessons WHERE student_id=?', [$id]);
    $avg = scalar('SELECT AVG(score/max_score*100) FROM exams WHERE student_id=? AND max_score>0', [$id]);
    $sn = ['active' => 'منتظم', 'inactive' => 'منقطع', 'graduated' => 'متخرج'];
    ?>
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
      <h4 class="m-0 d-flex align-items-center gap-3"><?= avatar_html($st['photo'], $st['name'], 72, 'border border-2 border-success-subtle') ?><?= e($st['name']) ?></h4>
      <div class="no-print"><button class="btn btn-outline-secondary" onclick="window.print()"><i class="bi bi-printer"></i> طباعة</button>
        <?php if (!empty($o['back'])): ?><a href="<?= e($o['back']) ?>" class="btn btn-outline-success">رجوع</a><?php endif; ?></div>
    </div>
    <div class="row g-3 mb-4">
      <div class="col-lg-6"><div class="card h-100"><div class="card-body">
        <p class="mb-1"><b>الحلقة:</b> <?= e($st['halaqa'] ?? '') ?></p>
        <p class="mb-1"><b>الشيخ:</b> <?= e($sheikh) ?></p>
        <p class="mb-1"><b>الحالة:</b> <?= e($sn[$st['status']] ?? '') ?></p>
        <p class="mb-1"><b>المستوى:</b> <?= e($st['level']) ?></p>
        <p class="mb-1"><b>تاريخ الالتحاق:</b> <?= e($st['join_date']) ?></p>
        <?php if (!empty($o['followups'])): ?><p class="mb-1"><b>ولي الأمر:</b> <?= e($st['guardian_name']) ?> - <span dir="ltr"><?= e($st['guardian_phone']) ?></span></p><?php endif; ?>
        <?php if (!empty($o['followups'])): ?><p class="mb-0"><b>ملاحظات:</b> <?= e($st['notes']) ?></p><?php endif; ?>
        <?php if (!empty($o['edit_photo'])): ?><hr class="no-print">
        <form method="post" enctype="multipart/form-data" class="no-print row g-2 align-items-end">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="photo">
          <div class="col-sm-8"><label class="form-label small mb-1">صورة الطالب (JPG/PNG/WEBP حتى 3MB)</label><input type="file" name="photo" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp"></div>
          <div class="col-sm-4"><button class="btn btn-sm btn-success w-100">رفع</button></div>
          <?php if ($st['photo']): ?><div class="col-12 form-check ms-2"><input class="form-check-input" type="checkbox" name="remove_photo" value="1" id="rp"><label class="form-check-label small" for="rp">حذف الصورة الحالية</label></div><?php endif; ?>
        </form><?php endif; ?>
      </div></div></div>
      <div class="col-lg-3 col-6"><div class="card text-bg-success h-100"><div class="card-body">نسبة الحضور<div class="fs-3 fw-bold"><?= $tot ? round($att / $tot * 100) . '%' : '—' ?></div><small><?= $att ?> من <?= $tot ?> حصة</small></div></div></div>
      <div class="col-lg-3 col-6"><div class="card text-bg-primary h-100"><div class="card-body">متوسط الاختبارات<div class="fs-3 fw-bold"><?= $avg !== null ? round($avg, 1) . '%' : '—' ?></div><small><?= count($exams) ?> اختبار</small></div></div></div>
    </div>

    <?php if ($meet): ?><div class="card mb-3 border-primary"><div class="card-header fw-bold bg-primary-subtle"><i class="bi bi-camera-video"></i> الاجتماعات القادمة</div><ul class="list-group list-group-flush">
      <?php foreach ($meet as $m): ?><li class="list-group-item d-flex justify-content-between align-items-center"><span><b><?= e($m['title']) ?></b> <small class="text-muted"><?= e($m['hname']) ?></small><br><small><?= e($m['start_at']) ?> (<?= (int)$m['duration'] ?> د)</small></span>
        <a class="btn btn-sm btn-primary" target="_blank" rel="noopener" href="<?= e($m['join_url']) ?>">انضمام</a></li><?php endforeach; ?>
    </ul></div><?php endif; ?>

    <?php if ($certs): ?><div class="card mb-3 border-warning"><div class="card-header fw-bold bg-warning-subtle"><i class="bi bi-patch-check"></i> الشهادات والإجازات</div><ul class="list-group list-group-flush">
      <?php foreach ($certs as $c): ?><li class="list-group-item d-flex justify-content-between align-items-center"><span><b><?= e($c['title']) ?></b> <span class="badge bg-light text-dark border"><?= e(cert_types()[$c['type']] ?? '') ?></span><br><small class="text-muted"><?= e($c['issue_date']) ?></small></span>
        <a class="btn btn-sm btn-outline-success" target="_blank" href="<?= e(root_url()) ?>/certificate.php?id=<?= (int)$c['id'] ?>"><i class="bi bi-printer"></i> عرض / طباعة</a></li><?php endforeach; ?>
    </ul></div><?php endif; ?>

    <?php if ($fees): ?><div class="card mb-3"><div class="card-header fw-bold">الرسوم</div><div class="table-responsive"><table class="table table-sm align-middle mb-0">
      <thead><tr><th>البيان</th><th>المبلغ</th><th>آخر موعد</th><th>الحالة</th><th></th></tr></thead><tbody>
      <?php foreach ($fees as $r): ?><tr><td><?= e($r['title']) ?></td><td><?= money($r['amount']) ?></td><td><?= e($r['due_date']) ?></td>
        <td><span class="badge bg-<?= ['unpaid' => 'warning', 'paid' => 'success', 'cancelled' => 'secondary'][$r['status']] ?? 'secondary' ?>"><?= e(['unpaid' => 'غير مدفوع', 'paid' => 'مدفوع', 'cancelled' => 'ملغي'][$r['status']] ?? $r['status']) ?></span></td>
        <td><?php if (!empty($o['pay']) && $r['status'] === 'unpaid' && $r['token']): ?><a class="btn btn-sm btn-success" href="<?= e(root_url()) ?>/pay.php?t=<?= e($r['token']) ?>">ادفع الآن</a><?php endif; ?></td></tr><?php endforeach; ?>
    </tbody></table></div></div><?php endif; ?>

    <div class="row g-3">
      <div class="col-lg-6"><div class="card"><div class="card-header fw-bold">آخر الحصص</div><div class="table-responsive"><table class="table table-sm mb-0">
        <thead><tr><th>التاريخ</th><th>الحضور</th><th>النوع</th><th>المقرر</th><th>التقدير</th></tr></thead><tbody>
        <?php foreach ($lessons as $r): ?><tr><td><?= e($r['lesson_date']) ?></td><td><?= e($r['attendance']) ?></td><td><?= e($r['lesson_type']) ?></td><td><?= e($r['part_range']) ?></td><td><?= e($r['rating']) ?></td></tr><?php endforeach; ?>
        <?php if (!$lessons): ?><tr><td colspan="5" class="text-center text-muted">لا توجد حصص</td></tr><?php endif; ?>
      </tbody></table></div></div></div>
      <div class="col-lg-6"><div class="card"><div class="card-header fw-bold">الاختبارات</div><div class="table-responsive"><table class="table table-sm mb-0">
        <thead><tr><th>التاريخ</th><th>النوع</th><th>المقرر</th><th>الدرجة</th></tr></thead><tbody>
        <?php foreach ($exams as $r): ?><tr><td><?= e($r['exam_date']) ?></td><td><?= e($r['exam_type']) ?></td><td><?= e($r['part_range']) ?></td><td><?= e($r['score']) ?> / <?= e($r['max_score']) ?></td></tr><?php endforeach; ?>
        <?php if (!$exams): ?><tr><td colspan="4" class="text-center text-muted">لا توجد اختبارات</td></tr><?php endif; ?>
      </tbody></table></div></div></div>
      <div class="col-lg-6"><div class="card"><div class="card-header fw-bold">الواجبات</div><div class="table-responsive"><table class="table table-sm mb-0">
        <thead><tr><th>الواجب</th><th>المقرر</th><th>التسليم</th><th>الحالة</th><th>التقدير</th></tr></thead><tbody>
        <?php foreach ($hw as $r): $late = $r['status'] === 'مطلوب' && $r['due_date'] && $r['due_date'] < date('Y-m-d'); ?><tr><td><?= e($r['title']) ?></td><td><?= e($r['part_range']) ?></td><td><?= e($r['due_date']) ?></td><td><?= $late ? '<span class="badge bg-danger">متأخر</span>' : e($r['status']) ?></td><td><?= e($r['grade']) ?></td></tr><?php endforeach; ?>
        <?php if (!$hw): ?><tr><td colspan="5" class="text-center text-muted">لا توجد واجبات</td></tr><?php endif; ?>
      </tbody></table></div></div></div>
      <?php if (!empty($o['followups'])): ?><div class="col-lg-6"><div class="card"><div class="card-header fw-bold">متابعة ولي الأمر</div><div class="table-responsive"><table class="table table-sm mb-0">
        <thead><tr><th>التاريخ</th><th>الوسيلة</th><th>الموضوع</th><th>التالي</th></tr></thead><tbody>
        <?php foreach ($fol as $r): ?><tr><td><?= e($r['contact_date']) ?></td><td><?= e($r['method']) ?></td><td><?= e($r['subject']) ?></td><td><?= e($r['next_date']) ?></td></tr><?php endforeach; ?>
        <?php if (!$fol): ?><tr><td colspan="4" class="text-center text-muted">لا يوجد تواصل مسجل</td></tr><?php endif; ?>
      </tbody></table></div></div></div><?php endif; ?>
    </div>
    <?php
}
