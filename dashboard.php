<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$user = getCurrentUser();
$role = $user['role'];

// Route to role-specific page
switch ($role) {
    case 'manager':  include __DIR__ . '/pages/manager.php';  break;
    case 'employee': include __DIR__ . '/pages/employee.php'; break;
    default:
        session_destroy();
        header('Location: /taskflow/index.php');
        exit;
}
