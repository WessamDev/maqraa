<?php
function save_image($key, $subdir, $max) {
    if (empty($_FILES[$key]['name']) || $_FILES[$key]['error'] !== UPLOAD_ERR_OK) return null;
    if ($_FILES[$key]['size'] > $max) throw new Exception('حجم الصورة أكبر من ' . round($max / 1048576) . 'MB');
    $info = @getimagesize($_FILES[$key]['tmp_name']);
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($types[$info[2]])) throw new Exception('الصورة يجب أن تكون JPG أو PNG أو WEBP');
    $dir = __DIR__ . '/../uploads/' . $subdir;
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $name = bin2hex(random_bytes(12)) . '.' . $types[$info[2]];
    if (!move_uploaded_file($_FILES[$key]['tmp_name'], "$dir/$name")) throw new Exception('تعذر حفظ الصورة');
    return $name;
}
function delete_upload($subdir, $name) {
    if ($name) @unlink(__DIR__ . '/../uploads/' . $subdir . '/' . basename($name));
}
function upload_url($subdir, $name) {
    return ($name && is_file(__DIR__ . '/../uploads/' . $subdir . '/' . basename($name))) ? root_url() . '/uploads/' . $subdir . '/' . rawurlencode(basename($name)) : '';
}
function save_photo($key, $old = null) { return save_image($key, 'avatars', 3 * 1024 * 1024); }
function delete_photo($name) {
    if ($name) @unlink(__DIR__ . '/../uploads/avatars/' . basename($name));
}
function release_photo($name) {
    if (!$name) return;
    if ((int)scalar('SELECT (SELECT COUNT(*) FROM users WHERE photo=?)+(SELECT COUNT(*) FROM students WHERE photo=?)', [$name, $name]) === 0) delete_photo($name);
}
function avatar_html($photo, $name, $size = 40, $class = '') {
    if ($photo) $src = root_url() . '/uploads/avatars/' . rawurlencode($photo);
    else {
        $colors = ['#1b5e4b', '#2e7d32', '#00695c', '#5d4037', '#37474f', '#6a1b9a', '#ad1457'];
        $bg = $colors[crc32((string)$name) % count($colors)];
        $ch = mb_substr(trim((string)$name) ?: '؟', 0, 1);
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100"><rect width="100" height="100" fill="' . $bg . '"/><text x="50" y="50" dy=".35em" text-anchor="middle" font-size="48" fill="#fff" font-family="sans-serif">' . htmlspecialchars($ch, ENT_XML1) . '</text></svg>';
        $src = 'data:image/svg+xml;utf8,' . rawurlencode($svg);
    }
    return '<img src="' . e($src) . '" alt="" width="' . (int)$size . '" height="' . (int)$size . '" class="rounded-circle ' . e($class) . '" style="object-fit:cover">';
}
function cat_opts($kind) {
    global $pdo;
    static $def = [
        'revenue' => ['رسوم اشتراك', 'رسوم دورات', 'مبيعات', 'إيرادات أخرى'],
        'expense' => ['رواتب ومكافآت', 'إيجار', 'كهرباء وماء', 'مصاحف وأدوات', 'جوائز وحوافز', 'أنشطة ورحلات', 'صيانة', 'مصروفات أخرى'],
        'donation' => ['نقدي', 'تحويل بنكي', 'عيني', 'كفالة طالب', 'وقف'],
        'exam' => ['حفظ', 'مراجعة', 'تجويد', 'تلاوة', 'اختبار شهري', 'اختبار نهائي'],
        'lesson' => ['حفظ جديد', 'مراجعة قريبة', 'مراجعة بعيدة', 'تلقين', 'تجويد'],
        'riwaya' => ['حفص عن عاصم', 'شعبة عن عاصم', 'قالون عن نافع', 'ورش عن نافع', 'الدوري عن أبي عمرو', 'السوسي عن أبي عمرو'],
        'cert_title' => ['شهادة تقدير', 'شهادة تفوق وتميّز', 'شهادة إتمام حفظ جزء', 'شهادة ختم القرآن الكريم'],
    ];
    try {
        $s = $pdo->prepare('SELECT name FROM categories WHERE kind=? AND is_active=1 ORDER BY sort_order,id');
        $s->execute([$kind]);
        $n = $s->fetchAll(PDO::FETCH_COLUMN);
    } catch (Throwable $e) { $n = $def[$kind] ?? []; }
    return $n ? array_combine($n, $n) : [];
}

function setting($key, $default = '0') {
    global $pdo;
    try {
        $s = $pdo->prepare('SELECT svalue FROM settings WHERE skey=?');
        $s->execute([$key]);
        $v = $s->fetchColumn();
        return $v === false ? $default : $v;
    } catch (Throwable $e) { return $default; }
}
function can_manage_categories($role) {
    return $role === 'admin' || has_perm('categories_fin', $role) || has_perm('categories_acad', $role);
}

/** الصلاحيات الافتراضية لكل دور (المدير لديه كل شيء دائماً) */
function perm_defaults() {
    $all = ['students', 'halaqat', 'lessons', 'exams', 'research', 'teacher_page', 'teachers_list', 'revenues', 'expenses', 'donations', 'invoices', 'payments', 'finance', 'teacher_accounts', 'categories_fin', 'categories_acad', 'certificates'];
    $t = array_fill_keys($all, 0); $a = array_fill_keys($all, 0);
    foreach (['students', 'halaqat', 'lessons', 'exams', 'research', 'teacher_page'] as $p) $t[$p] = 1;
    foreach (['teachers_list', 'revenues', 'expenses', 'donations', 'invoices', 'payments', 'finance', 'teacher_accounts', 'categories_fin'] as $p) $a[$p] = 1;
    return ['teacher' => $t, 'accountant' => $a];
}
function has_perm($perm, $role = null) {
    global $pdo;
    static $cache = null;
    $role = $role ?? ($_SESSION['user']['role'] ?? '');
    if ($role === 'admin') return true;
    if ($cache === null) {
        $cache = [];
        try { foreach ($pdo->query('SELECT role,perm,allowed FROM role_perms') as $r) $cache[$r['role']][$r['perm']] = (int)$r['allowed']; } catch (Throwable $e) {}
    }
    $d = perm_defaults();
    return (bool)($cache[$role][$perm] ?? ($d[$role][$perm] ?? 0));
}
function require_perm($perm) {
    require_login();
    if (!has_perm($perm)) { http_response_code(403); die('ليس لديك صلاحية للوصول لهذه الصفحة'); }
}
