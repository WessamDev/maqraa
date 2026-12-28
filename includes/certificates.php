<?php
function cert_styles() { return ['classic' => 'كلاسيكي (أخضر وذهبي)', 'royal' => 'ملكي (أزرق وذهبي)', 'modern' => 'عصري (فيروزي)']; }
function cert_types() { return ['appreciation' => 'شهادة تقدير', 'ijazah' => 'إجازة بالسند']; }
function cert_modes() { return ['حفظاً عن ظهر قلب', 'تلاوةً من المصحف']; }
function cert_status_labels() { return ['pending' => ['بانتظار الاعتماد', 'warning'], 'issued' => ['معتمدة', 'success'], 'revoked' => ['ملغاة', 'secondary']]; }
function cert_org() { return setting('org_name', 'حلقات تحفيظ القرآن الكريم'); }

function cert_serial() {
    do { $s = 'HQ-' . date('y') . '-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6)); }
    while (scalar('SELECT COUNT(*) FROM certificates WHERE serial=?', [$s]));
    return $s;
}
function cert_default_title($type, $riwaya) {
    return $type === 'ijazah' ? 'إجازة في القراءة' . ($riwaya ? ' برواية ' . $riwaya : '') : 'شهادة تقدير';
}
function cert_default_body($type, $name, array $d) {
    if ($type === 'ijazah') {
        $scope = trim($d['scope'] ?? '') ?: 'القرآن الكريم كاملاً';
        $mode = trim($d['recitation_mode'] ?? '');
        $riw = trim($d['riwaya'] ?? '');
        return 'الحمد لله رب العالمين، والصلاة والسلام على سيدنا محمد وعلى آله وصحبه أجمعين. أما بعد: فقد قرأ عليّ الطالب/ـة ' . $name . ' ' . $scope
            . ($mode ? ' ' . $mode : '') . ($riw ? ' برواية ' . $riw : '') . '، قراءةَ إتقانٍ وتجويد، فأجزتُه أن يقرئ بها غيره كما قرأ، بالسند المتصل الذي تلقيته به، والمبيَّن أدناه إلى النبي ﷺ. '
            . 'وأوصيه بتقوى الله في السر والعلن، وإخلاص النية، والعمل بالقرآن، وأن يؤدّي هذا السند بأمانة. نسأل الله أن ينفعه وينفع به.';
    }
    return 'تقديراً لجهوده المتميزة وحرصه على كتاب الله تعالى، تتشرف إدارة ' . cert_org() . ' بمنح الطالب/ـة ' . $name . ' هذه الشهادة، سائلين الله له دوام التوفيق والسداد.';
}
/** يحوّل نص السند (كل سطر راوٍ، وبعد " - " بيان اختياري) إلى مصفوفة */
function cert_isnad_lines($text) {
    $out = [];
    foreach (preg_split('/\R/u', (string)$text) as $l) {
        $l = trim($l);
        if ($l === '') continue;
        $p = preg_split('/\s+[-–—]\s+/u', $l, 2);
        $out[] = [trim($p[0]), trim($p[1] ?? '')];
    }
    return $out;
}
/** إنشاء/تحديث شهادة مع التنظيف. يعيد رقم الشهادة. يرمي Exception عند خطأ في البيانات */
function cert_save(array $d, $id = null) {
    global $pdo;
    $type = $d['type'] ?? '';
    if (!isset(cert_types()[$type])) throw new Exception('نوع الشهادة غير صحيح');
    $sid = (int)($d['student_id'] ?? 0);
    $name = scalar('SELECT name FROM students WHERE id=?', [$sid]);
    if (!$name) throw new Exception('اختر الطالب');
    $style = isset(cert_styles()[$d['style'] ?? '']) ? $d['style'] : 'classic';
    $status = in_array($d['status'] ?? '', ['pending', 'issued', 'revoked'], true) ? $d['status'] : 'pending';
    $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', $d['issue_date'] ?? '') ? $d['issue_date'] : null;
    if ($status === 'issued' && !$date) $date = date('Y-m-d');
    $t = fn($k, $max = 200) => mb_substr(trim($d[$k] ?? ''), 0, $max) ?: null;
    $riwaya = $t('riwaya', 80);
    if ($type === 'ijazah') {
        if (!$riwaya) throw new Exception('اختر الرواية');
        if (!cert_isnad_lines($d['isnad_text'] ?? '')) throw new Exception('أدخل السند (سطر لكل راوٍ) أو اختر سنداً محفوظاً');
    }
    $sm = array_key_exists('sign_manager', $d) ? (empty($d['sign_manager']) ? 0 : 1) : 1;
    $ss = !empty($d['sign_supervisor']) ? 1 : 0;
    $title = $t('title') ?: cert_default_title($type, $riwaya);
    $body = trim($d['body'] ?? '') ?: cert_default_body($type, $name, $d);
    $f = [$type, $sid, ((int)($d['issuer_id'] ?? 0)) ?: null, $title, $body, $riwaya, $t('recitation_mode', 40), $t('scope'),
          $t('isnad_title'), trim($d['isnad_text'] ?? '') ?: null, $style, $date, $status, $sm, $ss];
    if ($id) {
        $pdo->prepare('UPDATE certificates SET type=?,student_id=?,issuer_id=?,title=?,body=?,riwaya=?,recitation_mode=?,scope=?,isnad_title=?,isnad_text=?,style=?,issue_date=?,status=?,sign_manager=?,sign_supervisor=? WHERE id=?')->execute(array_merge($f, [(int)$id]));
        return (int)$id;
    }
    $pdo->prepare('INSERT INTO certificates (type,student_id,issuer_id,title,body,riwaya,recitation_mode,scope,isnad_title,isnad_text,style,issue_date,status,sign_manager,sign_supervisor,serial) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')->execute(array_merge($f, [cert_serial()]));
    return (int)$pdo->lastInsertId();
}
/** إنشاء شهادة من صفحة الشيخ: التقدير يُعتمد فوراً، والإجازة تنتظر اعتماد المدير */
function cert_teacher_create($tid, array $p) {
    global $pdo;
    $sid = (int)($p['student_id'] ?? 0);
    if (!scalar('SELECT COUNT(*) FROM students s JOIN halaqat h ON h.id=s.halaqa_id WHERE s.id=? AND h.teacher_id=?', [$sid, $tid])) return [false, 'اختر طالباً من حلقاتك'];
    $type = $p['type'] ?? '';
    $d = ['type' => $type, 'student_id' => $sid, 'issuer_id' => $tid, 'style' => $p['style'] ?? 'classic', 'title' => $p['title'] ?? '', 'body' => $p['body'] ?? '',
          'riwaya' => $p['riwaya'] ?? '', 'recitation_mode' => $p['recitation_mode'] ?? '', 'scope' => $p['scope'] ?? '', 'issue_date' => $p['issue_date'] ?? '',
          'status' => $type === 'appreciation' ? 'issued' : 'pending', 'sign_manager' => 1, 'sign_supervisor' => !empty($p['sign_supervisor']) ? 1 : 0];
    if ($type === 'ijazah') {
        $row = $pdo->prepare('SELECT title, chain_text FROM isnads WHERE id=? AND (teacher_id=? OR teacher_id IS NULL)');
        $row->execute([(int)($p['isnad_id'] ?? 0), $tid]);
        $r = $row->fetch();
        if (!$r) return [false, 'اختر سنداً من أسانيدك المحفوظة'];
        $d['isnad_title'] = $r['title']; $d['isnad_text'] = $r['chain_text'];
    }
    try { cert_save($d); } catch (Exception $e) { return [false, $e->getMessage()]; }
    return [true, $type === 'ijazah' ? 'تم إرسال طلب الإجازة للمدير للاعتماد' : 'تم إصدار شهادة التقدير'];
}
