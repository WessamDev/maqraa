<?php
function opts(array $a) { return array_combine($a, $a); }

function handle_upload($k) {
    if (empty($_FILES[$k]['name']) || $_FILES[$k]['error'] !== UPLOAD_ERR_OK) return null;
    $ext = strtolower(pathinfo($_FILES[$k]['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['pdf', 'doc', 'docx', 'txt', 'jpg', 'jpeg', 'png'], true)) return null;
    if ($_FILES[$k]['size'] > 10 * 1024 * 1024) return null;
    $dir = __DIR__ . '/../uploads';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $name = bin2hex(random_bytes(12)) . '.' . $ext;
    move_uploaded_file($_FILES[$k]['tmp_name'], "$dir/$name");
    return $name;
}

/** صفحة إدارة عامة: إضافة / تعديل / حذف / بحث / إجماليات */
function render_crud(array $c) {
    global $pdo;
    $t = $c['table'];
    $F = $c['fields'];
    $own = $c['own'] ?? '1=1';
    foreach ($F as $k => $f) {
        if (isset($f['sql'])) $F[$k]['options'] = $pdo->query($f['sql'])->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    $err = '';
    $self = $c['self'] ?? strtok($_SERVER['REQUEST_URI'], '?');

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        check_csrf();
        $act = $_POST['action'] ?? '';
        $id = (int)($_POST['id'] ?? 0);
        if ($act === 'delete' && $id) {
            try { $pdo->prepare("DELETE FROM `$t` WHERE id=? AND ($own)")->execute([$id]); flash('تم الحذف بنجاح'); }
            catch (PDOException $e) { flash('لا يمكن الحذف لارتباط السجل ببيانات أخرى', 'danger'); }
            redirect($self);
        }
        if ($act === 'save') {
            $vals = [];
            foreach ($F as $k => $f) {
                $type = $f['type'] ?? 'text';
                if ($type === 'file') { $p = handle_upload($k); if ($p !== null) $vals[$k] = $p; continue; }
                $v = trim($_POST[$k] ?? '');
                if ($type === 'password') {
                    if ($v === '') { if (!$id) $err = 'كلمة المرور مطلوبة'; continue; }
                    $v = password_hash($v, PASSWORD_DEFAULT);
                } elseif (!empty($f['required']) && $v === '') {
                    $err = 'الحقل مطلوب: ' . $f['label'];
                }
                if ($v === '') $v = null;
                if (isset($f['options']) && empty($f['dyn']) && $v !== null && !array_key_exists($v, $f['options'])) $v = null;
                $vals[$k] = $v;
            }
            if (!empty($c['force'])) $vals = array_merge($vals, $c['force']);
            if (!$err && $vals) {
                try {
                    if ($id) {
                        $set = implode(',', array_map(fn($k) => "`$k`=:$k", array_keys($vals)));
                        $vals['__id'] = $id;
                        $pdo->prepare("UPDATE `$t` SET $set WHERE id=:__id AND ($own)")->execute($vals);
                    } else {
                        $cols = array_keys($vals);
                        $pdo->prepare("INSERT INTO `$t` (`" . implode('`,`', $cols) . "`) VALUES (:" . implode(',:', $cols) . ")")->execute($vals);
                        if (isset($c['after_insert'])) $c['after_insert']($vals);
                    }
                    flash('تم الحفظ بنجاح');
                    redirect($self);
                } catch (PDOException $e) {
                    $err = $e->getCode() == '23000' ? 'القيمة مكررة أو البيانات غير صالحة' : 'تعذر الحفظ';
                }
            }
        }
    }

    $edit = null;
    $eid = (int)($_GET['edit'] ?? 0);
    if ($eid) { $s = $pdo->prepare("SELECT * FROM `$t` WHERE id=? AND ($own)"); $s->execute([$eid]); $edit = $s->fetch() ?: null; }
    $cur = ($_POST && $err) ? $_POST : ($edit ?: ($c['defaults'] ?? []));
    $formId = $edit['id'] ?? ($err ? (int)($_POST['id'] ?? 0) : 0);
    $open = $edit || $err;
    foreach ($F as $k => $f) if (!empty($f['dyn']) && !empty($cur[$k]) && !isset($F[$k]['options'][$cur[$k]])) $F[$k]['options'][$cur[$k]] = $cur[$k];

    $q = $c['query'] ?? "SELECT * FROM `$t`";
    if (!empty($c['where'])) $q .= ' WHERE ' . $c['where'];
    $rows = $pdo->query($q . ' ORDER BY ' . ($c['order'] ?? 'id DESC'))->fetchAll();
    ?>
    <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
        <h4 class="m-0"><?= e($c['title']) ?></h4>
        <div class="d-flex gap-2">
            <input id="tblSearch" class="form-control" style="max-width:240px" placeholder="بحث...">
            <button class="btn btn-success" data-bs-toggle="collapse" data-bs-target="#formBox"><i class="bi bi-plus-lg"></i> <?= e($c['add_label'] ?? 'إضافة') ?></button>
        </div>
    </div>

    <div class="collapse <?= $open ? 'show' : '' ?>" id="formBox">
      <div class="card mb-4"><div class="card-body">
        <?php if ($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>
        <form method="post" enctype="multipart/form-data" class="row g-3">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= (int)$formId ?>">
            <?php foreach ($F as $k => $f): $type = $f['type'] ?? 'text'; $val = $cur[$k] ?? ''; ?>
                <div class="<?= $type === 'textarea' ? 'col-12' : 'col-md-6' ?>">
                    <label class="form-label"><?= e($f['label']) ?><?= !empty($f['required']) ? ' <span class="text-danger">*</span>' : '' ?></label>
                    <?php if ($type === 'textarea'): ?>
                        <textarea name="<?= $k ?>" rows="3" class="form-control"><?= e($val) ?></textarea>
                    <?php elseif ($type === 'select'): ?>
                        <select name="<?= $k ?>" class="form-select">
                            <option value="">— اختر —</option>
                            <?php foreach ($f['options'] as $ov => $ol): ?>
                                <option value="<?= e($ov) ?>" <?= (string)$val === (string)$ov ? 'selected' : '' ?>><?= e($ol) ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php elseif ($type === 'file'): ?>
                        <input type="file" name="<?= $k ?>" class="form-control" accept=".pdf,.doc,.docx,.txt,.jpg,.jpeg,.png">
                        <?php if ($val): ?><small class="text-muted">الملف الحالي: <a href="<?= e(root_url()) ?>/uploads/<?= e($val) ?>" target="_blank">عرض</a> (اتركه فارغاً للإبقاء عليه)</small><?php endif; ?>
                    <?php elseif ($type === 'password'): ?>
                        <input type="password" name="<?= $k ?>" class="form-control" autocomplete="new-password" placeholder="<?= $formId ? 'اتركها فارغة بدون تغيير' : '' ?>">
                    <?php else:
                        $it = ['number' => 'number', 'date' => 'date', 'tel' => 'tel'][$type] ?? 'text'; ?>
                        <input type="<?= $it ?>" <?= $it === 'number' ? 'step="any" min="0"' : '' ?> name="<?= $k ?>" value="<?= e($val) ?>" class="form-control" <?= !empty($f['required']) ? 'required' : '' ?>>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
            <div class="col-12 d-flex gap-2">
                <button class="btn btn-success"><i class="bi bi-check-lg"></i> حفظ</button>
                <a href="<?= e($self) ?>" class="btn btn-outline-secondary">إلغاء</a>
            </div>
        </form>
      </div></div>
    </div>

    <div class="card"><div class="table-responsive">
      <table class="table table-hover align-middle mb-0" id="dataTable">
        <thead class="table-light"><tr>
            <th>#</th>
            <?php foreach ($c['columns'] as $lbl): ?><th><?= e($lbl) ?></th><?php endforeach; ?>
            <th style="width:170px">إجراءات</th>
        </tr></thead>
        <tbody>
        <?php $n = 0; foreach ($rows as $r): $n++; ?>
            <tr>
                <td><?= $n ?></td>
                <?php foreach ($c['columns'] as $k => $lbl):
                    $v = $r[$k] ?? '';
                    if (isset($c['format'][$k])) echo '<td>' . $c['format'][$k]($v, $r) . '</td>';
                    elseif (isset($F[$k]['options'])) echo '<td>' . e($F[$k]['options'][$v] ?? $v) . '</td>';
                    elseif (($F[$k]['type'] ?? '') === 'file') echo '<td>' . ($v ? '<a href="' . e(root_url()) . '/uploads/' . e($v) . '" target="_blank"><i class="bi bi-paperclip"></i> ملف</a>' : '') . '</td>';
                    elseif (($F[$k]['type'] ?? '') === 'number' && is_numeric($v)) echo '<td>' . e(money($v)) . '</td>';
                    else echo '<td>' . e($v) . '</td>';
                endforeach; ?>
                <td class="text-nowrap">
                    <?= isset($c['row_actions']) ? $c['row_actions']($r) : '' ?>
                    <a class="btn btn-sm btn-outline-primary" href="<?= e($self . (strpos($self, '?') !== false ? '&' : '?') . 'edit=' . (int)$r['id']) ?>"><i class="bi bi-pencil"></i></a>
                    <form method="post" class="d-inline" onsubmit="return confirm('هل أنت متأكد من الحذف؟')">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                        <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="<?= count($c['columns']) + 2 ?>" class="text-center text-muted py-4">لا توجد بيانات</td></tr><?php endif; ?>
        </tbody>
        <?php if (!empty($c['sum']) && $rows): ?>
        <tfoot class="table-light fw-bold"><tr>
            <td colspan="<?= count($c['columns']) + 2 ?>">
                <?php foreach ($c['sum'] as $col => $lbl): ?>
                    <?= e($lbl) ?>: <span class="text-success"><?= money(array_sum(array_column($rows, $col))) ?></span> &nbsp;
                <?php endforeach; ?>
            </td></tr></tfoot>
        <?php endif; ?>
      </table>
    </div></div>
    <?php
}
