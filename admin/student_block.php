<?php
/**
 * admin/student_block.php
 * -----------------------
 * Blocks or unblocks a student by toggling their status.
 * Prevents blocking/unblocking admin accounts.
 */
require_once __DIR__ . '/../config/app.php';
requireAdminAccess();

$studentId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$action    = $_GET['action'] ?? '';

if ($studentId <= 0 || !in_array($action, ['block', 'unblock'], true)) {
    setFlashMessage('Invalid request.', 'error');
    redirect('/quizmaster/admin/students.php');
}

try {
    // Make sure the target is a student, not an admin.
    $stmt = db()->prepare('SELECT role, full_name FROM users WHERE id = ?');
    $stmt->execute([$studentId]);
    $user = $stmt->fetch();

    if (!$user) {
        setFlashMessage('User not found.', 'error');
        redirect('/quizmaster/admin/students.php');
    }
    if ($user['role'] !== 'student') {
        setFlashMessage('You can only block or unblock student accounts.', 'error');
        redirect('/quizmaster/admin/students.php');
    }

    $newStatus = $action === 'block' ? 'blocked' : 'active';
    $stmt = db()->prepare('UPDATE users SET status = ? WHERE id = ?');
    $stmt->execute([$newStatus, $studentId]);

    setFlashMessage(
        $user['full_name'] . ' has been ' . ($action === 'block' ? 'blocked' : 'unblocked') . '.',
        $action === 'block' ? 'warning' : 'success'
    );
} catch (PDOException $e) {
    error_log('Student block: ' . $e->getMessage());
    setFlashMessage('Could not update the student status.', 'error');
}

redirect('/quizmaster/admin/students.php');
