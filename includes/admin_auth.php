<?php
/**
 * includes/admin_auth.php
 * -----------------------
 * Thin wrapper that makes admin pages read clearly.
 *
 * Instead of writing  requireAdmin();  at the top of every admin page,
 * you can write  requireAdminAccess();  which does the same check.
 * Keeping it in its own file matches the requested folder structure
 * and makes the intent obvious to beginners.
 */

/**
 * Guard for admin-only pages. Redirects non-admins to the admin login.
 */
function requireAdminAccess(): void
{
    requireAdmin();
}
