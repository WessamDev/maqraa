<?php
require __DIR__ . '/../includes/init.php';
require_perm('lessons');
$title = 'lessons';
include __DIR__ . '/../includes/header.php';
render_crud(cfg_lessons());
include __DIR__ . '/../includes/footer.php';
