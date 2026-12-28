<?php
require_login();
$role = $_SESSION['user']['role'];
$flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
$roleNames = ['teacher' => 'الشيخ', 'student' => 'الطالب', 'guardian' => 'ولي الأمر'];
$ph = $pdo->prepare('SELECT photo FROM users WHERE id=?'); $ph->execute([$_SESSION['user']['id']]); $myPhoto = $ph->fetchColumn() ?: null;
layout_open(['title' => $title ?? '', 'brand' => 'بوابة حلقات التحفيظ', 'brand_icon' => 'bi-book-half', 'area' => 'portal', 'groups' => portal_nav_groups($role),
    'photo' => $myPhoto, 'user_name' => $_SESSION['user']['name'], 'role_label' => $roleNames[$role] ?? $role, 'flash' => $flash]);
