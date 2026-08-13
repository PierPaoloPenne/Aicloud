<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_login();

$pdo = get_db();

$id = isset($_GET['id']) && ctype_digit($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) { flash('error','Invalid service ID.'); redirect('services.php'); }

$allowed_categories = ['NLP','Vision','Speech','ML Platform','Data Analytics','Automation','Security','Generative AI'];
$allowed_pricing    = ['Pay-as-you-go','Subscription','Free Tier + PAYG','Custom/Enterprise'];

// Load existing record — parameterised
$stmt = $pdo->prepare('SELECT * FROM services WHERE service_id = :id');
$stmt->execute([':id' => $id]);
$service = $stmt->fetch();
if (!$service) { flash('error','Service not found.'); redirect('services.php'); }

// Load existing use-case mappings
$uc_stmt = $pdo->prepare('SELECT use_case_id FROM service_use_cases WHERE service_id = :id');
$uc_stmt->execute([':id' => $id]);
$existing_ucs = array_column($uc_stmt->fetchAll(), 'use_case_id');

$errors = [];
$form   = array_merge($service, ['use_cases' => $existing_ucs]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request token.';
    } else {
        $form['provider_id']    = (int)($_POST['provider_id'] ?? 0);
        $form['service_name']   = trim($_POST['service_name'] ?? '');
        $form['category']       = trim($_POST['category'] ?? '');
        $form['description']    = trim($_POST['description'] ?? '');
        $form['pricing_model']  = trim($_POST['pricing_model'] ?? '');
        $form['price_from_usd'] = trim($_POST['price_from_usd'] ?? '');
        $form['price_unit']     = trim($_POST['price_unit'] ?? '');
        $form['free_tier']      = isset($_POST['free_tier']) ? 1 : 0;
        $form['launch_year']    = trim($_POST['launch_year'] ?? '');
        $form['is_active']      = isset($_POST['is_active']) ? 1 : 0;
        $form['use_cases']      = array_map('intval', (array)($_POST['use_cases'] ?? []));

        if (!$form['provider_id']) $errors[] = 'Provider is required.';
        if ($form['service_name'] === '') $errors[] = 'Service name is required.';
        elseif (strlen($form['service_name']) > 150) $errors[] = 'Service name too long.';
        if (!in_array($form['category'], $allowed_categories, true)) $errors[] = 'Invalid category.';
        if ($form['description'] === '') $errors[] = 'Description is required.';
        if (!in_array($form['pricing_model'], $allowed_pricing, true)) $errors[] = 'Invalid pricing model.';
        if ($form['price_from_usd'] !== '' && !is_numeric($form['price_from_usd'])) $errors[] = 'Price must be a number.';
        if ($form['launch_year'] !== '' && (!ctype_digit($form['launch_year']) || $form['launch_year'] < 2000 || $form['launch_year'] > 2030))
            $errors[] = 'Launch year must be between 2000 and 2030.';

        if (empty($errors)) {
            // UPDATE — fully parameterised
            $upd = $pdo->prepare(
                'UPDATE services SET
                   provider_id    = :provider_id,
                   service_name   = :service_name,
                   category       = :category,
                   description    = :description,
                   pricing_model  = :pricing_model,
                   price_from_usd = :price_from_usd,
                   price_unit     = :price_unit,
                   free_tier      = :free_tier,
                   launch_year    = :launch_year,
                   is_active      = :is_active
                 WHERE service_id = :service_id'
            );
            $upd->execute([
                ':provider_id'    => $form['provider_id'],
                ':service_name'   => $form['service_name'],
                ':category'       => $form['category'],
                ':description'    => $form['description'],
                ':pricing_model'  => $form['pricing_model'],
                ':price_from_usd' => $form['price_from_usd'] !== '' ? (float)$form['price_from_usd'] : null,
                ':price_unit'     => $form['price_unit'] !== '' ? $form['price_unit'] : null,
                ':free_tier'      => $form['free_tier'],
                ':launch_year'    => $form['launch_year'] !== '' ? (int)$form['launch_year'] : null,
                ':is_active'      => $form['is_active'],
                ':service_id'     => $id,
            ]);

            // Sync use-case links: delete all then re-insert
            $del_uc = $pdo->prepare('DELETE FROM service_use_cases WHERE service_id = :sid');
            $del_uc->execute([':sid' => $id]);
            if (!empty($form['use_cases'])) {
                $ins_uc = $pdo->prepare('INSERT IGNORE INTO service_use_cases (service_id, use_case_id) VALUES (:sid,:uid)');
                foreach ($form['use_cases'] as $uid) {
                    $ins_uc->execute([':sid' => $id, ':uid' => $uid]);
                }
            }

            flash('success', 'Service updated successfully.');
            redirect('services.php');
        }
    }
}

$providers = $pdo->query('SELECT provider_id, name FROM providers ORDER BY name')->fetchAll();
$use_cases = $pdo->query('SELECT use_case_id, name, icon FROM use_cases ORDER BY name')->fetchAll();
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

$page_title = 'Edit Service';
$is_admin   = true;
include '../includes/header.php';
?>
<div class="admin-layout">
  <?php include 'sidebar.php'; ?>
  <div class="admin-main">
    <div style="margin-bottom:1.5rem">
      <a href="services.php" class="btn btn-sm btn-outline"><i class="fa-solid fa-arrow-left"></i> Back</a>
    </div>
    <h2><i class="fa-solid fa-pen" style="color:var(--accent)"></i> Edit Service</h2>
    <p style="color:var(--text-muted);font-size:.88rem;margin-bottom:1.5rem">
      Editing: <strong><?= h($service['service_name']) ?></strong> (ID #<?= $id ?>)
    </p>

    <?php if (!empty($errors)): ?>
      <div class="flash flash-error" style="margin-bottom:1.5rem;display:block">
        <strong><i class="fa-solid fa-circle-xmark"></i> Errors:</strong>
        <ul style="margin:.5rem 0 0 1.2rem">
          <?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form class="form-card" method="POST" action="edit_service.php?id=<?= $id ?>" novalidate>
      <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">

      <div class="form-row">
        <div class="form-group">
          <label>Provider <span class="required">*</span></label>
          <select name="provider_id" required>
            <?php foreach ($providers as $p): ?>
              <option value="<?= $p['provider_id'] ?>" <?= $form['provider_id']==$p['provider_id']?'selected':'' ?>>
                <?= h($p['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Category <span class="required">*</span></label>
          <select name="category" required>
            <?php foreach ($allowed_categories as $c): ?>
              <option value="<?= h($c) ?>" <?= $form['category']===$c?'selected':'' ?>><?= h($c) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="form-group">
        <label>Service Name <span class="required">*</span></label>
        <input type="text" name="service_name" maxlength="150"
               value="<?= h($form['service_name']) ?>" required>
      </div>

      <div class="form-group">
        <label>Description <span class="required">*</span></label>
        <textarea name="description" rows="4"><?= h($form['description']) ?></textarea>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label>Pricing Model <span class="required">*</span></label>
          <select name="pricing_model">
            <?php foreach ($allowed_pricing as $pm): ?>
              <option value="<?= h($pm) ?>" <?= $form['pricing_model']===$pm?'selected':'' ?>><?= h($pm) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Starting Price (USD)</label>
          <input type="number" name="price_from_usd" min="0" step="0.00001"
                 value="<?= h($form['price_from_usd'] ?? '') ?>">
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label>Price Unit</label>
          <input type="text" name="price_unit" maxlength="60" value="<?= h($form['price_unit'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label>Launch Year</label>
          <input type="number" name="launch_year" min="2000" max="2030" value="<?= h($form['launch_year'] ?? '') ?>">
        </div>
      </div>

      <div class="form-group">
        <label>Use Cases</label>
        <div style="display:flex;flex-wrap:wrap;gap:.5rem;margin-top:.25rem">
          <?php foreach ($use_cases as $uc): ?>
            <label style="display:inline-flex;align-items:center;gap:.4rem;cursor:pointer;
                   background:var(--bg);border:1px solid var(--border);border-radius:8px;
                   padding:.4rem .85rem;font-size:.84rem;color:var(--text)">
              <input type="checkbox" name="use_cases[]" value="<?= $uc['use_case_id'] ?>"
                     <?= in_array((int)$uc['use_case_id'], array_map('intval',$form['use_cases']))?'checked':'' ?>>
              <i class="fa-solid <?= h($uc['icon']) ?>" style="color:var(--accent)"></i>
              <?= h($uc['name']) ?>
            </label>
          <?php endforeach; ?>
        </div>
      </div>

      <div style="display:flex;gap:1.5rem;margin-top:.5rem">
        <label style="display:inline-flex;align-items:center;gap:.5rem;cursor:pointer;font-size:.9rem">
          <input type="checkbox" name="free_tier" <?= $form['free_tier']?'checked':'' ?>> Free Tier Available
        </label>
        <label style="display:inline-flex;align-items:center;gap:.5rem;cursor:pointer;font-size:.9rem">
          <input type="checkbox" name="is_active" <?= $form['is_active']?'checked':'' ?>> Active
        </label>
      </div>

      <div style="margin-top:1.75rem;display:flex;gap:.75rem;flex-wrap:wrap">
        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Update Service</button>
        <a href="services.php" class="btn btn-outline">Cancel</a>
        <a href="delete_service.php?id=<?= $id ?>&csrf=<?= h($_SESSION['csrf_token'] ?? '') ?>"
           class="btn btn-danger" data-confirm="Delete '<?= addslashes($service['service_name']) ?>'?"
           style="margin-left:auto">
          <i class="fa-solid fa-trash"></i> Delete
        </a>
      </div>
    </form>
  </div>
</div>
<?php include '../includes/footer.php'; ?>
