<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_login();

$pdo = get_db();

$services = $pdo->query(
  'SELECT s.service_id, s.service_name, s.category, s.pricing_model,
          s.price_from_usd, s.free_tier, s.is_active,
          p.name AS provider_name
   FROM services s JOIN providers p ON s.provider_id = p.provider_id
   ORDER BY p.name, s.service_name'
)->fetchAll();

$page_title = 'Manage Services';
$is_admin   = true;
include '../includes/header.php';
?>
<div class="admin-layout">
  <?php include 'sidebar.php'; ?>
  <div class="admin-main">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.5rem">
      <h2><i class="fa-solid fa-grid-2" style="color:var(--accent)"></i> All Services</h2>
      <a href="add_service.php" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Add Service</a>
    </div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Service</th><th>Provider</th><th>Category</th><th>Pricing</th><th>Free</th><th>Active</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($services as $s): ?>
          <tr>
            <td><a href="../service.php?id=<?= $s['service_id'] ?>"><?= h($s['service_name']) ?></a></td>
            <td><?= h($s['provider_name']) ?></td>
            <td><?= h($s['category']) ?></td>
            <td style="font-size:.8rem"><?= h($s['pricing_model']) ?></td>
            <td><?= $s['free_tier'] ? '<i class="fa-solid fa-check compare-check"></i>' : '–' ?></td>
            <td><?= $s['is_active'] ? '<i class="fa-solid fa-check compare-check"></i>' : '<i class="fa-solid fa-xmark compare-cross"></i>' ?></td>
            <td style="white-space:nowrap">
              <a href="edit_service.php?id=<?= $s['service_id'] ?>" class="btn btn-sm btn-outline">Edit</a>
              <a href="delete_service.php?id=<?= $s['service_id'] ?>&csrf=<?= h($_SESSION['csrf_token'] ?? '') ?>"
                 class="btn btn-sm btn-danger"
                 data-confirm="Permanently delete '<?= addslashes($s['service_name']) ?>'?">Delete</a>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php include '../includes/footer.php'; ?>
