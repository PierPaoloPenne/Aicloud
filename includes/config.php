<?php
/**
 * Database Configuration – AI Cloud Services Catalogue
 * Uses PDO with prepared statements throughout (anti-SQL-injection).
 */

define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'aicloud_catalogue');
define('DB_USER', 'root');          // Change to your MySQL user
define('DB_PASS', '');              // Change to your MySQL password
define('DB_CHARSET', 'utf8mb4');

define('SITE_NAME', 'CloudAI Catalogue');
define('SITE_VERSION', '1.0.0');

/**
 * Returns a singleton PDO connection.
 * PDO is used exclusively – never raw mysqli/mysql_query –
 * to enforce parameterised queries and prevent SQL injection.
 */
function get_db(): PDO {
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            DB_HOST, DB_PORT, DB_NAME, DB_CHARSET
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,  // Real prepared statements
            PDO::MYSQL_ATTR_FOUND_ROWS   => true,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Never expose DB credentials/errors to end users
            error_log('DB Connection failed: ' . $e->getMessage());
            die('<p style="color:red;font-family:sans-serif;">
                 Database connection failed. Please try again later.</p>');
        }
    }

    return $pdo;
}

/**
 * Sanitise output – always escape before echoing to HTML.
 */
function h(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * Redirect helper.
 */
function redirect(string $url): void {
    header('Location: ' . $url);
    exit;
}

/**
 * Flash message helper (session-based).
 */
function flash(string $type, string $msg): void {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function get_flash(): ?array {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}
