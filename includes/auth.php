<?php
if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/db.php';

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function getCurrentUser() {
    if (!isLoggedIn()) return null;
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: /taskflow/index.php');
        exit;
    }
}

function requireRole(...$roles) {
    requireLogin();
    $user = getCurrentUser();
    if (!in_array($user['role'], $roles)) {
        header('Location: /taskflow/dashboard.php');
        exit;
    }
}

function logout() {
    session_destroy();
    header('Location: /taskflow/index.php');
    exit;
}
