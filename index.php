<?php
require __DIR__ . '/includes/init.php';
if (empty($_SESSION['user'])) redirect('login.php');
redirect(in_array($_SESSION['user']['role'], ['admin', 'accountant'], true) ? 'admin/index.php' : 'portal/index.php');
