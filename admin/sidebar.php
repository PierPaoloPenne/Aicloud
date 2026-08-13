<nav class="admin-sidebar">
  <h4>Content</h4>
  <a href="dashboard.php"   <?= basename($_SERVER['PHP_SELF'])==='dashboard.php'  ?'class="active"':'' ?>>
    <i class="fa-solid fa-gauge-high"></i> Dashboard</a>
  <a href="services.php"    <?= basename($_SERVER['PHP_SELF'])==='services.php'   ?'class="active"':'' ?>>
    <i class="fa-solid fa-grid-2"></i> Services</a>
  <a href="add_service.php" <?= basename($_SERVER['PHP_SELF'])==='add_service.php'?'class="active"':'' ?>>
    <i class="fa-solid fa-plus"></i> Add Service</a>
  <a href="providers.php"   <?= basename($_SERVER['PHP_SELF'])==='providers.php'  ?'class="active"':'' ?>>
    <i class="fa-solid fa-building"></i> Providers</a>
  <a href="use_cases.php"   <?= basename($_SERVER['PHP_SELF'])==='use_cases.php'  ?'class="active"':'' ?>>
    <i class="fa-solid fa-tags"></i> Use Cases</a>
  <h4 style="margin-top:1.25rem">Site</h4>
  <a href="../index.php" target="_blank">
    <i class="fa-solid fa-arrow-up-right-from-square"></i> View Site</a>
  <a href="logout.php">
    <i class="fa-solid fa-right-from-bracket"></i> Logout</a>
</nav>
