<?php
/**
 * Authentication helpers – AI Cloud Services Catalogue
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Strict',
        'use_strict_mode' => true,
    ]);
}

function is_logged_in(): bool {
    return !empty($_SESSION['admin_id']);
}

/**
 * Enforce admin login – call at top of every admin page.
 */
function require_login(): void {
    if (!is_logged_in()) {
        header('Location: ../admin/login.php');
        exit;
    }
}

/**
 * Attempt login with username + password.
 * Uses PDO prepared statement (no SQL injection risk).
 * Uses password_verify() – never compare plain-text passwords.
 */
function attempt_login(string $username, string $password): bool {
    require_once __DIR__ . '/config.php';
    $pdo = get_db();

    // Parameterised query – username is bound, never interpolated
    $stmt = $pdo->prepare(
        'SELECT admin_id, password_hash, full_name
         FROM admin_users
         WHERE username = :username
         LIMIT 1'
    );
    $stmt->execute([':username' => $username]);
    $row = $stmt->fetch();

    if ($row && password_verify($password, $row['password_hash'])) {
        // Regenerate session ID on privilege escalation (session fixation defence)
        session_regenerate_id(true);
        $_SESSION['admin_id']   = $row['admin_id'];
        $_SESSION['admin_name'] = $row['full_name'];
        return true;
    }
    return false;
}

function logout(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $p['path'], $p['domain'], $p['secure'], $p['httponly']
        );
    }
    session_destroy();
}
