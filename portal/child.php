<?php
require __DIR__ . '/../includes/init.php';
require_login();
$AREA = 'portal';
$uid = (int)$_SESSION['user']['id'];
$id = (int)($_GET['id'] ?? 0);
if ($_SESSION['user']['role'] !== 'guardian' || !scalar('SELECT COUNT(*) FROM guardian_students WHERE user_id=? AND student_id=?', [$uid, $id])) { http_response_code(403); die('ليس لديك صلاحية لعرض هذا الطالب'); }
$s = $pdo->prepare('SELECT s.*, h.name AS halaqa, h.teacher_id FROM students s LEFT JOIN halaqat h ON h.id=s.halaqa_id WHERE s.id=?');
$s->execute([$id]);
$st = $s->fetch();
if (!$st) { http_response_code(404); die('الطالب غير موجود'); }
$title = 'تفاصيل الابن';
include __DIR__ . '/../includes/portal_header.php';
render_student_page($st, ['edit_photo' => false, 'followups' => true, 'fees' => true, 'pay' => true, 'back' => 'index.php']);
include __DIR__ . '/../includes/footer.php';
