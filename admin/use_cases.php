<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_login();

$pdo = get_db();

$errors  = [];
$editing = null;
$form    = ['name'=>'','icon'=>'fa-robot','description'=>''];

if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

$icon_options = [
    'fa-robot','fa-headset','fa-shield-halved','fa-chart-line','fa-pen-nib',
    'fa-heart-pulse','fa-cart-shopping','fa-gears','fa-microphone',
    'fa-brain','fa-eye','fa-code','fa-database','fa-lock'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf   = $_POST['csrf_token'] ?? '';
    $action = $_POST['action'] ?? '';

    if ($csrf !== $_SESSION['csrf_token']) {
        $errors[] = 'Invalid security token.';
    } else {
        if ($action === 'add' || $action === 'edit') {
            $form['name']        = trim($_POST['name'] ?? '');
            $form['icon']        = trim($_POST['icon'] ?? 'fa-robot');
            $form['description'] = trim($_POST['description'] ?? '');
            $edit_id = (int)($_POST['edit_id'] ?? 0);

            if ($form['name'] === '') $errors[] = 'Use case name is required.';
            elseif (strlen($form['name']) > 80) $errors[] = 'Name too long.';
            if (!in_array($form['icon'], $icon_options, true)) $form['icon'] = 'fa-robot';

            if (empty($errors)) {
                if ($action === 'add') {
                    $pdo->prepare('INSERT INTO use_cases (name, icon, description) VALUES (:name,:icon,:desc)')
                        ->execute([':name'=>$form['name'],':icon'=>$form['icon'],':desc'=>$form['description']?:null]);
                    flash('success', 'Use case added.');
                } else {
                    $pdo->prepare('UPDATE use_cases SET name=:name, icon=:icon, description=:desc WHERE use_case_id=:id')
                        ->execute([':name'=>$form['name'],':icon'=>$form['icon'],':desc'=>$form['description']?:null,':id'=>$edit_id]);
                    flash('success', 'Use case updated.');
                }
                redirect('use_cases.php');
            } else {
                if ($action === 'edit') $editing = (int)($_POST['edit_id'] ?? 0);
            }

        } elseif ($action === 'delete') {
            $del_id = (int)($_POST['del_id'] ?? 0);
            // Cascade will handle service_use_cases rows
            $pdo->prepare('DELETE FROM use_cases WHERE use_case_id = :id')->execute([':id'=>$del_id]);
            flash('success', 'Use case deleted.');
            redirect('use_cases.php');
        }
    }
}

if (isset($_GET['edit']) && ctype_digit($_GET['edit'])) {
    $editing = (int)$_GET['edit'];
    $estmt = $pdo->prepare('SELECT * FROM use_cases WHERE use_case_id = :id');
    $estmt->execute([':id' => $editing]);
    $erow = $estmt->fetch();
    if ($erow) $form = $erow;
}

$use_cases = $pdo->query(
    'SELECT uc.*, COUNT(suc.service_id) AS svc_count
     FROM use_cases uc LEFT JOIN service_use_cases suc ON uc.use_case_id = suc.use_case_id
     GROUP BY uc.use_case_id ORDER BY uc.name'
)->fetchAll();

$page_title = 'Manage Use Cases';
$is_admin   = true;
include '../includes/header.php';
?>
<div class="admin-layout">
  <?php include 'sidebar.php'; ?>
  <div class="admin-main">
    <h2><i class="fa-solid fa-tags" style="color:var(--accent)"></i> Manage Use Cases</h2>

    <div class="form-card" style="margin-bottom:2rem">
      <h3 style="font-size:1rem;margin-bottom:1.25rem">
        <?= $editing ? '<i class="fa-solid fa-pen"></i> Edit Use Case' : '<i class="fa-solid fa-plus"></i> Add Use Case' ?>
      </h3>
      <?php if (!empty($errors)): ?>
        <div class="flash flash-error" style="margin-bottom:1rem;display:block">
          <?php foreach ($errors as $e): ?><div><?= h($e) ?></div><?php endforeach; ?>
        </div>
      <?php endif; ?>
      <form method="POST" action="use_cases.php" novalidate>
        <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
        <input type="hidden" name="action" value="<?= $editing ? 'edit' : 'add' ?>">
        <?php if ($editing): ?><input type="hidden" name="edit_id" value="<?= $editing ?>"><?php endif; ?>
        <div class="form-row">
          <div class="form-group">
            <label>Name <span class="required">*</span></label>
            <input type="text" name="name" maxlength="80" value="<?= h($form['name']) ?>" required>
          </div>
          <div class="form-group">
            <label>Icon (Font Awesome class)</label>
            <select name="icon">
              <?php foreach ($icon_options as $ic): ?>
                <option value="<?= h($ic) ?>" <?= $form['icon']===$ic?'selected':'' ?>>
                  <?= h($ic) ?>
                </option>
              <?php endforeach; ?>
            </select>
            <div class="form-hint">
              Preview: <i class="fa-solid <?= h($form['icon']) ?>" style="color:var(--accent)"></i>
            </div>
          </div>
        </div>
        <div class="form-group">
          <label>Description</label>
          <textarea name="description" rows="2"><?= h($form['description'] ?? '') ?></textarea>
        </div>
        <div style="display:flex;gap:.75rem">
          <button type="submit" class="btn btn-primary">
            <i class="fa-solid fa-floppy-disk"></i> <?= $editing ? 'Update' : 'Add Use Case' ?>
          </button>
          <?php if ($editing): ?><a href="use_cases.php" class="btn btn-outline">Cancel</a><?php endif; ?>
        </div>
      </form>
    </div>

    <div class="table-wrap">
      <table>
        <thead><tr><th>Icon</th><th>Name</th><th>Description</th><th>Services</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($use_cases as $uc): ?>
          <tr>
            <td><i class="fa-solid <?= h($uc['icon']) ?>" style="color:var(--accent);font-size:1.1rem"></i></td>
            <td><strong><?= h($uc['name']) ?></strong></td>
            <td style="font-size:.82rem;color:var(--text-muted);max-width:280px">
              <?= $uc['description'] ? h(mb_substr($uc['description'],0,80)).'…' : '–' ?>
            </td>
            <td><?= $uc['svc_count'] ?></td>
            <td style="white-space:nowrap">
              <a href="use_cases.php?edit=<?= $uc['use_case_id'] ?>" class="btn btn-sm btn-outline">Edit</a>
              <form method="POST" action="use_cases.php" style="display:inline">
                <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="del_id" value="<?= $uc['use_case_id'] ?>">
                <button type="submit" class="btn btn-sm btn-danger"
                        data-confirm="Delete use case '<?= addslashes($uc['name']) ?>'?">Delete</button>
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
