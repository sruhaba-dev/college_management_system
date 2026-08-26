<?php
/**
 * Shared helper functions used across the whole application.
 */

/** Escape output to prevent XSS. Use this around every echoed variable. */
function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/** Trim + strip tags on raw input coming from $_POST / $_GET. */
function clean($value): string
{
    return trim(strip_tags((string)($value ?? '')));
}

/** Redirect helper. */
function redirect(string $url): void
{
    header("Location: $url");
    exit;
}

/** Store a one-time flash message in the session. */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/** Pop and render all flash messages as Bootstrap alerts. */
function render_flash(): void
{
    if (empty($_SESSION['flash'])) {
        return;
    }
    foreach ($_SESSION['flash'] as $flash) {
        $type = $flash['type'] === 'error' ? 'danger' : e($flash['type']);
        echo '<div class="alert alert-' . $type . ' alert-dismissible fade show" role="alert">'
            . e($flash['message'])
            . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
    }
    unset($_SESSION['flash']);
}

/** Generate (or reuse) a CSRF token for the current session. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Output a hidden CSRF input field. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Verify CSRF token from a POST request; kills the request on failure. */
function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!$token || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        set_flash('error', 'Your session expired or the request was invalid. Please try again.');
        redirect($_SERVER['HTTP_REFERER'] ?? '/');
    }
}

/** Log an action into activity_logs. */
function log_activity(PDO $pdo, ?int $userId, string $action, string $description = ''): void
{
    try {
        $stmt = $pdo->prepare(
            "INSERT INTO activity_logs (user_id, action, description, ip_address) VALUES (?, ?, ?, ?)"
        );
        $stmt->execute([$userId, $action, $description, $_SERVER['REMOTE_ADDR'] ?? null]);
    } catch (Exception $e) {
        // Never let logging break the app.
    }
}

/** Convert numeric total marks (out of 100) into a letter grade + GPA point. */
function calculate_grade(float $total): array
{
    if ($total >= 90) return ['A+', 4.00];
    if ($total >= 85) return ['A', 4.00];
    if ($total >= 80) return ['A-', 3.70];
    if ($total >= 75) return ['B+', 3.30];
    if ($total >= 70) return ['B', 3.00];
    if ($total >= 65) return ['B-', 2.70];
    if ($total >= 60) return ['C+', 2.30];
    if ($total >= 55) return ['C', 2.00];
    if ($total >= 50) return ['D', 1.00];
    return ['F', 0.00];
}

/** Format a date nicely for display. */
function fmt_date(?string $date, string $format = 'd M Y'): string
{
    if (!$date) return '-';
    $ts = strtotime($date);
    return $ts ? date($format, $ts) : '-';
}

/** Format currency for display (PKR). */
function fmt_money($amount): string
{
    return 'Rs. ' . number_format((float)$amount, 2);
}

/** Generate a unique code such as challan or receipt numbers. */
function generate_code(string $prefix): string
{
    return $prefix . '-' . date('Y') . '-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
}
