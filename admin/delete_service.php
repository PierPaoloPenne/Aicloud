<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_login();

$pdo = get_db();

// Validate ID and CSRF token — never trust GET/POST without validation
$id   = isset($_GET['id'])   && ctype_digit($_GET['id'])  ? (int)$_GET['id']  : 0;
$csrf = $_GET['csrf'] ?? '';

if (!$id) {
    flash('error', 'Invalid service ID.');
    redirect('services.php');
}

if ($csrf !== ($_SESSION['csrf_token'] ?? '')) {
    flash('error', 'Invalid security token. Action cancelled.');
    redirect('services.php');
}

// Fetch service name before deleting (for the success message)
$stmt = $pdo->prepare('SELECT service_name FROM services WHERE service_id = :id');
$stmt->execute([':id' => $id]);
$svc = $stmt->fetch();

if (!$svc) {
    flash('error', 'Service not found.');
    redirect('services.php');
}

// DELETE — parameterised, cascade deletes Order_Items via FK ON DELETE CASCADE
$del = $pdo->prepare('DELETE FROM services WHERE service_id = :id');
$del->execute([':id' => $id]);

flash('success', 'Service "' . $svc['service_name'] . '" has been deleted.');
redirect('services.php');
