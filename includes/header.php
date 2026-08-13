<?php
// Shared layout header — included by every public and admin page.
// Expects $page_title to be set by the calling page, and $is_admin
// to be set (bool) by pages that live inside /admin.
$base    = !empty($is_admin) ? '../' : '';
$assets  = !empty($is_admin) ? '../' : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= isset($page_title) ? h($page_title) . ' – ' . SITE_NAME : SITE_NAME ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Space+Mono:wght@400;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="<?= $assets ?>css/style.css">
</head>
<body>

<nav class="navbar">
  <div class="nav-inner">
    <a href="<?= $base ?>index.php" class="nav-brand">
      <i class="fa-solid fa-cloud-bolt brand-icon"></i> <?= SITE_NAME ?>
    </a>
    <button class="nav-toggle" aria-label="Toggle navigation"><i class="fa-solid fa-bars"></i></button>
    <ul class="nav-links">
      <li><a href="<?= $base ?>index.php" <?= ($page_title ?? '')==='Home'?'class="active"':'' ?>>Home</a></li>
      <li><a href="<?= $base ?>catalogue.php" <?= ($page_title ?? '')==='Catalogue'?'class="active"':'' ?>>Catalogue</a></li>
      <li><a href="<?= $base ?>compare.php" <?= ($page_title ?? '')==='Compare Providers'?'class="active"':'' ?>>Compare</a></li>
      <li><a href="<?= $base ?>search.php" <?= ($page_title ?? '')==='Search'?'class="active"':'' ?>>Search</a></li>
      <?php if (is_logged_in()): ?>
        <li><a href="<?= $base ?>admin/dashboard.php" class="nav-admin-btn"><i class="fa-solid fa-gauge-high"></i> Dashboard</a></li>
      <?php else: ?>
        <li><a href="<?= $base ?>admin/login.php" class="nav-admin-btn"><i class="fa-solid fa-lock"></i> Admin</a></li>
      <?php endif; ?>
    </ul>
  </div>
</nav>

<?php $flash = get_flash(); if ($flash): ?>
  <div class="flash flash-<?= h($flash['type']) ?>">
    <i class="fa-solid fa-circle-<?= $flash['type']==='success' ? 'check' : 'xmark' ?>"></i>
    <?= h($flash['msg']) ?>
  </div>
<?php endif; ?>

<div class="main-content">
