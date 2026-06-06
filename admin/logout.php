<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
auth_logout();
header('Location: ' . url('admin/login.php'));
exit;
