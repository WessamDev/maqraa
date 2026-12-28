<?php
require __DIR__ . '/../includes/init.php';
require_login();
$AREA = 'portal';
$id = (int)($_GET['id'] ?? 0);
$s = $pdo->prepare('SELECT s.*, h.name AS halaqa, h.teacher_id FROM students s LEFT JOIN halaqat h ON h.id=s.halaqa_id WHERE s.id=?');
$s->execute([$id]);
$st = $s->fetch();
if ($_SESSION['user']['role'] !== 'teacher') { http_response_code(403); die('ليس لديك صلاحية'); }
if (!$st) { http_response_code(404); die('الطالب غير موجود'); }
if ((int)$st['teacher_id'] !== (int)$_SESSION['user']['id']) { http_response_code(403); die('هذا الطالب ليس في حلقاتك'); }
student_photo_post($st, true, 'student_view.php?id=' . $id);
$title = 'ملف الطالب';
include __DIR__ . '/../includes/portal_header.php';
render_student_page($st, ['edit_photo' => true, 'followups' => true, 'fees' => false, 'pay' => false, 'back' => 'teacher.php?tab=students']);
include __DIR__ . '/../includes/footer.php';
