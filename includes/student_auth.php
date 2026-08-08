<?php
/**
 * includes/student_auth.php
 * ------------------------
 * Thin wrapper that makes student pages read clearly.
 *
 * Writing  requireStudentAccess();  at the top of a student page
 * documents that the page is for students only.
 */

/**
 * Guard for student-only pages. Redirects non-students to the login page.
 */
function requireStudentAccess(): void
{
    requireStudent();
}
