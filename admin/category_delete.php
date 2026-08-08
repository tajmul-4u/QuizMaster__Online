<?php
/**
 * admin/category_delete.php
 * -------------------------
 * Deletes a category. Prevents deletion if quizzes are attached.
 */
require_once __DIR__ . '/../config/app.php';
requireAdminAccess();

$catId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($catId <= 0) {
    setFlashMessage('Invalid category.', 'error');
    redirect('/quizmaster/admin/categories.php');
}

// Check for linked quizzes.
try {
    $stmt = db()->prepare('SELECT COUNT(*) AS cnt FROM quizzes WHERE category_id = ?');
    $stmt->execute([$catId]);
    $quizCount = (int) $stmt->fetch()['cnt'];

    if ($quizCount > 0) {
        setFlashMessage('Cannot delete this category because ' . $quizCount . ' quiz(zes) are linked to it. Remove or reassign those quizzes first.', 'error');
        redirect('/quizmaster/admin/categories.php');
    }

    $stmt = db()->prepare('DELETE FROM categories WHERE id = ?');
    $stmt->execute([$catId]);
    setFlashMessage('Category deleted.', 'success');
} catch (PDOException $e) {
    error_log('Category delete: ' . $e->getMessage());
    setFlashMessage('Could not delete the category.', 'error');
}

redirect('/quizmaster/admin/categories.php');
