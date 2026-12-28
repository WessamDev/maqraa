<?php
require_login();
$role = $_SESSION['user']['role'];
$can = fn($roles) => $role === 'admin' || in_array($role, $roles, true);
$flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
$roleNames = ['admin' => 'مدير النظام', 'teacher' => 'معلم', 'accountant' => 'محاسب'];
$ph = $pdo->prepare('SELECT photo FROM users WHERE id=?'); $ph->execute([$_SESSION['user']['id']]); $myPhoto = $ph->fetchColumn() ?: null;
layout_open(['title' => $title ?? '', 'brand' => 'أكاديمية يونس', 'brand_icon' => 'bi-gear-wide-connected', 'area' => 'admin', 'groups' => admin_nav_groups(),
    'photo' => $myPhoto, 'user_name' => $_SESSION['user']['name'], 'role_label' => $roleNames[$role] ?? $role, 'flash' => $flash]);
