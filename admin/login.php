<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

if (is_logged_in()) { redirect('dashboard.php'); }

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF token check
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        // Basic input validation before hitting the DB
        if ($username === '' || $password === '') {
            $error = 'Please enter both username and password.';
        } elseif (strlen($username) > 60 || strlen($password) > 128) {
            $error = 'Invalid credentials.';
        } elseif (attempt_login($username, $password)) {
            flash('success', 'Welcome back, ' . $_SESSION['admin_name'] . '!');
            redirect('dashboard.php');
        } else {
            // Generic error — don't reveal whether username or password was wrong
            $error = 'Invalid username or password.';
            // Small delay to slow brute-force attempts
            usleep(500000);
        }
    }
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Admin Login – <?= SITE_NAME ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Space+Mono:wght@400;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<div class="login-wrap">
  <div class="login-card">
    <div style="text-align:center;font-size:2.2rem;color:var(--accent);margin-bottom:1rem">
      <i class="fa-solid fa-cloud-bolt"></i>
    </div>
    <h2><?= SITE_NAME ?></h2>
    <p>Administrator Login</p>

    <?php if ($error): ?>
      <div class="flash flash-error" style="margin-bottom:1rem">
        <i class="fa-solid fa-circle-xmark"></i> <?= h($error) ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="login.php" novalidate>
      <!-- CSRF token – invisible to user, prevents cross-site form submission -->
      <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">

      <div class="form-group">
        <label for="username">Username</label>
        <input type="text" id="username" name="username"
               value="<?= h($_POST['username'] ?? '') ?>"
               autocomplete="username" required maxlength="60">
      </div>
      <div class="form-group">
        <label for="password">Password</label>
        <input type="password" id="password" name="password"
               autocomplete="current-password" required maxlength="128">
      </div>

      <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;margin-top:.5rem">
        <i class="fa-solid fa-right-to-bracket"></i> Sign In
      </button>
    </form>
    <p style="text-align:center;margin-top:1.25rem;font-size:.82rem;color:var(--text-muted)">
      <a href="../index.php">← Back to site</a>
    </p>
    <p style="text-align:center;margin-top:.5rem;font-size:.75rem;color:var(--text-muted)">
      Demo credentials: <code>admin</code> / <code>Admin@1234</code>
    </p>
  </div>
</div>
</body>
</html>
