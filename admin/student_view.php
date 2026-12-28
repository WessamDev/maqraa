<?php
require __DIR__ . '/../includes/init.php';
require_perm('students');
$AREA = 'admin';
$id = (int)($_GET['id'] ?? 0);
$s = $pdo->prepare('SELECT s.*, h.name AS halaqa, h.teacher_id FROM students s LEFT JOIN halaqat h ON h.id=s.halaqa_id WHERE s.id=?');
$s->execute([$id]);
$st = $s->fetch();
if (!$st) { http_response_code(404); die('الطالب غير موجود'); }
$isAdmin = $_SESSION['user']['role'] === 'admin';
student_photo_post($st, $isAdmin, 'student_view.php?id=' . $id);
$title = 'ملف الطالب';
include __DIR__ . '/../includes/header.php';
render_student_page($st, ['edit_photo' => $isAdmin, 'followups' => true, 'fees' => $isAdmin || has_perm('invoices'), 'pay' => false, 'back' => 'students.php']);
include __DIR__ . '/../includes/footer.php';
