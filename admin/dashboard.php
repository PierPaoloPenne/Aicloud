<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_login();

$pdo = get_db();

$stats = $pdo->query('SELECT
  (SELECT COUNT(*) FROM services  WHERE is_active=1) AS active_svc,
  (SELECT COUNT(*) FROM services)                    AS total_svc,
  (SELECT COUNT(*) FROM providers)                   AS providers,
  (SELECT COUNT(*) FROM use_cases)                   AS use_cases
')->fetch();

$recent = $pdo->query(
  'SELECT s.service_id, s.service_name, s.category, s.created_at,
          p.name AS provider_name
   FROM services s JOIN providers p ON s.provider_id = p.provider_id
   ORDER BY s.created_at DESC LIMIT 8'
)->fetchAll();

$page_title = 'Admin Dashboard';
$is_admin   = true;
include '../includes/header.php';
?>

<div class="admin-layout">
  <?php include 'sidebar.php'; ?>
  <div class="admin-main">
    <h2><i class="fa-solid fa-gauge-high" style="color:var(--accent)"></i> Dashboard</h2>

    <div class="admin-stats">
      <div class="stat-card"><div class="stat-val"><?= $stats['active_svc'] ?></div><div class="stat-lbl">Active Services</div></div>
      <div class="stat-card"><div class="stat-val"><?= $stats['total_svc']  ?></div><div class="stat-lbl">Total Services</div></div>
      <div class="stat-card"><div class="stat-val"><?= $stats['providers']  ?></div><div class="stat-lbl">Providers</div></div>
      <div class="stat-card"><div class="stat-val"><?= $stats['use_cases']  ?></div><div class="stat-lbl">Use Cases</div></div>
    </div>

    <div style="display:flex;gap:1rem;margin-bottom:2rem;flex-wrap:wrap">
      <a href="add_service.php"  class="btn btn-primary"><i class="fa-solid fa-plus"></i> Add Service</a>
      <a href="providers.php"    class="btn btn-outline"><i class="fa-solid fa-building"></i> Manage Providers</a>
      <a href="use_cases.php"    class="btn btn-outline"><i class="fa-solid fa-tags"></i> Manage Use Cases</a>
    </div>

    <h3 style="font-size:1rem;margin-bottom:1rem">Recently Added</h3>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Service</th><th>Provider</th><th>Category</th><th>Added</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($recent as $r): ?>
          <tr>
            <td><a href="../service.php?id=<?= $r['service_id'] ?>"><?= h($r['service_name']) ?></a></td>
            <td><?= h($r['provider_name']) ?></td>
            <td><?= h($r['category']) ?></td>
            <td style="font-size:.8rem;color:var(--text-muted)"><?= date('d M Y', strtotime($r['created_at'])) ?></td>
            <td>
              <a href="edit_service.php?id=<?= $r['service_id'] ?>" class="btn btn-sm btn-outline">Edit</a>
              <a href="delete_service.php?id=<?= $r['service_id'] ?>&csrf=<?= h($_SESSION['csrf_token'] ?? '') ?>"
                 class="btn btn-sm btn-danger" data-confirm="Delete '<?= addslashes($r['service_name']) ?>'?">Delete</a>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div style="margin-top:1rem"><a href="services.php" class="btn btn-outline btn-sm">View All Services</a></div>
  </div>
</div>

<?php include '../includes/footer.php'; ?>
