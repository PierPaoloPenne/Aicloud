<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_login();

$pdo = get_db();

$errors  = [];
$success = '';
$editing = null;
$form    = ['name'=>'','logo_class'=>'prov-generic','website_url'=>'','founded_year'=>'','hq_country'=>''];

if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

// ── HANDLE POST ACTIONS ──────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if ($csrf !== $_SESSION['csrf_token']) {
        $errors[] = 'Invalid security token.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'add' || $action === 'edit') {
            $form['name']         = trim($_POST['name'] ?? '');
            $form['logo_class']   = trim($_POST['logo_class'] ?? 'prov-generic');
            $form['website_url']  = trim($_POST['website_url'] ?? '');
            $form['founded_year'] = trim($_POST['founded_year'] ?? '');
            $form['hq_country']   = trim($_POST['hq_country'] ?? '');
            $edit_id = (int)($_POST['edit_id'] ?? 0);

            if ($form['name'] === '') $errors[] = 'Provider name is required.';
            elseif (strlen($form['name']) > 80) $errors[] = 'Name too long (max 80 chars).';
            if ($form['founded_year'] !== '' && (!ctype_digit($form['founded_year']) || $form['founded_year'] < 1900 || $form['founded_year'] > 2030))
                $errors[] = 'Invalid founding year.';
            if ($form['website_url'] !== '' && !filter_var($form['website_url'], FILTER_VALIDATE_URL))
                $errors[] = 'Invalid website URL.';

            if (empty($errors)) {
                $params = [
                    ':name'         => $form['name'],
                    ':logo_class'   => $form['logo_class'],
                    ':website_url'  => $form['website_url'] ?: null,
                    ':founded_year' => $form['founded_year'] ? (int)$form['founded_year'] : null,
                    ':hq_country'   => $form['hq_country'] ?: null,
                ];

                if ($action === 'add') {
                    $stmt = $pdo->prepare(
                        'INSERT INTO providers (name, logo_class, website_url, founded_year, hq_country)
                         VALUES (:name, :logo_class, :website_url, :founded_year, :hq_country)'
                    );
                    $stmt->execute($params);
                    flash('success', 'Provider "' . $form['name'] . '" added.');
                } else {
                    $params[':id'] = $edit_id;
                    $stmt = $pdo->prepare(
                        'UPDATE providers SET name=:name, logo_class=:logo_class,
                         website_url=:website_url, founded_year=:founded_year, hq_country=:hq_country
                         WHERE provider_id=:id'
                    );
                    $stmt->execute($params);
                    flash('success', 'Provider updated.');
                }
                redirect('providers.php');
            } else {
                if ($action === 'edit') $editing = (int)($_POST['edit_id'] ?? 0);
            }

        } elseif ($action === 'delete') {
            $del_id = (int)($_POST['del_id'] ?? 0);
            // Check if provider has services — prevent orphan delete
            $chk = $pdo->prepare('SELECT COUNT(*) FROM services WHERE provider_id = :id');
            $chk->execute([':id' => $del_id]);
            if ($chk->fetchColumn() > 0) {
                flash('error', 'Cannot delete: this provider has services. Remove or reassign them first.');
            } else {
                $pdo->prepare('DELETE FROM providers WHERE provider_id = :id')->execute([':id' => $del_id]);
                flash('success', 'Provider deleted.');
            }
            redirect('providers.php');
        }
    }
}

// ── LOAD FOR EDIT ──────────────────────────────────────────
if (isset($_GET['edit']) && ctype_digit($_GET['edit'])) {
    $editing = (int)$_GET['edit'];
    $estmt = $pdo->prepare('SELECT * FROM providers WHERE provider_id = :id');
    $estmt->execute([':id' => $editing]);
    $erow = $estmt->fetch();
    if ($erow) $form = $erow;
}

$providers = $pdo->query(
    'SELECT p.*, COUNT(s.service_id) AS svc_count
     FROM providers p LEFT JOIN services s ON p.provider_id = s.provider_id
     GROUP BY p.provider_id ORDER BY p.name'
)->fetchAll();

$page_title = 'Manage Providers';
$is_admin   = true;
include '../includes/header.php';
?>
<div class="admin-layout">
  <?php include 'sidebar.php'; ?>
  <div class="admin-main">
    <h2><i class="fa-solid fa-building" style="color:var(--accent)"></i> Manage Providers</h2>

    <!-- ADD / EDIT FORM -->
    <div class="form-card" style="margin-bottom:2rem">
      <h3 style="font-size:1rem;margin-bottom:1.25rem">
        <?= $editing ? '<i class="fa-solid fa-pen"></i> Edit Provider' : '<i class="fa-solid fa-plus"></i> Add Provider' ?>
      </h3>
      <?php if (!empty($errors)): ?>
        <div class="flash flash-error" style="margin-bottom:1rem;display:block">
          <?php foreach ($errors as $e): ?><div><?= h($e) ?></div><?php endforeach; ?>
        </div>
      <?php endif; ?>
      <form method="POST" action="providers.php" novalidate>
        <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
        <input type="hidden" name="action" value="<?= $editing ? 'edit' : 'add' ?>">
        <?php if ($editing): ?>
          <input type="hidden" name="edit_id" value="<?= $editing ?>">
        <?php endif; ?>
        <div class="form-row">
          <div class="form-group">
            <label>Provider Name <span class="required">*</span></label>
            <input type="text" name="name" maxlength="80" value="<?= h($form['name']) ?>" required>
          </div>
          <div class="form-group">
            <label>CSS Logo Class</label>
            <input type="text" name="logo_class" maxlength="40" value="<?= h($form['logo_class'] ?? '') ?>" placeholder="prov-aws">
            <div class="form-hint">e.g. prov-aws, prov-azure, prov-gcp</div>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label>HQ Country</label>
            <input type="text" name="hq_country" maxlength="60" value="<?= h($form['hq_country'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label>Founded Year</label>
            <input type="number" name="founded_year" min="1900" max="2030" value="<?= h($form['founded_year'] ?? '') ?>">
          </div>
        </div>
        <div class="form-group">
          <label>Website URL</label>
          <input type="url" name="website_url" maxlength="200" value="<?= h($form['website_url'] ?? '') ?>" placeholder="https://...">
        </div>
        <div style="display:flex;gap:.75rem;margin-top:.5rem">
          <button type="submit" class="btn btn-primary">
            <i class="fa-solid fa-floppy-disk"></i> <?= $editing ? 'Update Provider' : 'Add Provider' ?>
          </button>
          <?php if ($editing): ?>
            <a href="providers.php" class="btn btn-outline">Cancel</a>
          <?php endif; ?>
        </div>
      </form>
    </div>

    <!-- PROVIDERS TABLE -->
    <div class="table-wrap">
      <table>
        <thead><tr><th>Provider</th><th>Country</th><th>Founded</th><th>Services</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($providers as $p): ?>
          <tr>
            <td>
              <span class="<?= h($p['logo_class']) ?>" style="margin-right:.4rem"><i class="fa-solid fa-circle" style="font-size:.7rem"></i></span>
              <strong><?= h($p['name']) ?></strong>
            </td>
            <td><?= h($p['hq_country'] ?? '–') ?></td>
            <td><?= h($p['founded_year'] ?? '–') ?></td>
            <td>
              <a href="../catalogue.php?provider=<?= $p['provider_id'] ?>" style="color:var(--accent)">
                <?= $p['svc_count'] ?> service<?= $p['svc_count']!=1?'s':'' ?>
              </a>
            </td>
            <td style="white-space:nowrap">
              <a href="providers.php?edit=<?= $p['provider_id'] ?>" class="btn btn-sm btn-outline">Edit</a>
              <form method="POST" action="providers.php" style="display:inline">
                <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="del_id" value="<?= $p['provider_id'] ?>">
                <button type="submit" class="btn btn-sm btn-danger"
                        data-confirm="Delete provider '<?= addslashes($p['name']) ?>'?">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php include '../includes/footer.php'; ?>
