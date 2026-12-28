<?php
require __DIR__ . '/../includes/init.php';
require_perm('exams');
$title = 'exams';
include __DIR__ . '/../includes/header.php';
render_crud(cfg_exams());
include __DIR__ . '/../includes/footer.php';
