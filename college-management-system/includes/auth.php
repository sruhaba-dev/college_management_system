<?php
/**
 * Authentication & authorization helpers.
 * Requires: session already started, $pdo available (see config.php).
 */

/** Is anyone logged in? */
function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

/** Get the logged-in user's role, or null. */
function current_role(): ?string
{
    return $_SESSION['role'] ?? null;
}

/** Get the logged-in user's id, or null. */
function current_user_id(): ?int
{
    return $_SESSION['user_id'] ?? null;
}

/**
 * Restrict a page to one or more roles. Redirects to login if not
 * authenticated, or to a 403 message if authenticated with the wrong role.
 * Call this at the very top of every protected page.
 *
 * @param string|array $roles single role or array of allowed roles
 */
function require_role($roles): void
{
    if (!is_logged_in()) {
        set_flash('error', 'Please log in to continue.');
        redirect(role_login_redirect());
    }
    $roles = is_array($roles) ? $roles : [$roles];
    if (!in_array(current_role(), $roles, true)) {
        http_response_code(403);
        die('<div style="font-family:sans-serif;padding:40px;text-align:center;">'
            . '<h2>403 - Access Denied</h2>'
            . '<p>You do not have permission to view this page.</p>'
            . '<a href="/">Go back</a></div>');
    }
}

/** Compute the relative path back to the login page from a nested role folder. */
function role_login_redirect(): string
{
    return '/login.php';
}

/** Returns the base folder (e.g. "admin") for a given role. */
function role_folder(string $role): string
{
    return $role; // admin, teacher, student, accountant, librarian
}
