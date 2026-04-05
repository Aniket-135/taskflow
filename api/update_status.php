<?php
// api/update_status.php — AJAX endpoint (employee only)
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['error' => 'Unauthorized']); exit;
}

$user = getCurrentUser();
if ($user['role'] !== 'employee') {
    echo json_encode(['error' => 'Only employees can update status']); exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$taskId    = (int)($input['task_id'] ?? 0);
$newStatus = $input['status'] ?? '';

$allowed = ['pending', 'in-progress', 'done'];
if (!$taskId || !in_array($newStatus, $allowed)) {
    echo json_encode(['error' => 'Invalid input']); exit;
}

$db = getDB();

// Verify this task belongs to the employee
$stmt = $db->prepare("SELECT id FROM tasks WHERE id=? AND assigned_to=?");
$stmt->execute([$taskId, $user['id']]);
if (!$stmt->fetch()) {
    echo json_encode(['error' => 'Task not found or not yours']); exit;
}

// Update
$completedAt = $newStatus === 'done' ? date('Y-m-d H:i:s') : null;
$stmt = $db->prepare("UPDATE tasks SET status=?, completed_at=? WHERE id=?");
$stmt->execute([$newStatus, $completedAt, $taskId]);

echo json_encode(['success' => true]);
