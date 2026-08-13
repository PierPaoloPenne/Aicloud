<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

$pdo = get_db();

$q       = isset($_GET['q'])        ? trim($_GET['q'])        : '';
$uc_filt = isset($_GET['usecase'])  && ctype_digit($_GET['usecase']) ? (int)$_GET['usecase'] : 0;

$results = [];
$searched = $q !== '' || $uc_filt > 0;

if ($searched) {
    // All matching done via PDO prepared statements — no raw user input in SQL
    $params  = [];
    $where   = ['s.is_active = 1'];

    if ($q !== '') {
        // LIKE search on name and description — value bound, not interpolated
        $where[] = '(s.service_name LIKE :q OR s.description LIKE :q OR p.name LIKE :q)';
        $params[':q'] = '%' . $q . '%';
    }

    if ($uc_filt > 0) {
        $where[] = 'EXISTS (
            SELECT 1 FROM service_use_cases suc
            WHERE suc.service_id = s.service_id AND suc.use_case_id = :uc
        )';
        $params[':uc'] = $uc_filt;
    }

    $stmt = $pdo->prepare(
        'SELECT s.service_id, s.service_name, s.category, s.description,
                s.pricing_model, s.price_from_usd, s.free_tier,
                p.name AS provider_name, p.logo_class
         FROM services s JOIN providers p ON s.provider_id = p.provider_id
         WHERE ' . implode(' AND ', $where) . '
         ORDER BY s.service_name
         LIMIT 50'
    );
    $stmt->execute($params);
    $results = $stmt->fetchAll();
}

$use_cases = $pdo->query('SELECT use_case_id, name, icon FROM use_cases ORDER BY name')->fetchAll();

$cat_badge = [
  'NLP'=>'badge-nlp','Vision'=>'badge-vision','Speech'=>'badge-speech',
  'ML Platform'=>'badge-ml','Data Analytics'=>'badge-data',
  'Automation'=>'badge-auto','Security'=>'badge-security','Generative AI'=>'badge-genai'
];

$page_title = 'Search';
include 'includes/header.php';
?>

<div class="search-hero">
  <h1>Search AI Services</h1>
  <p style="color:var(--text-muted);margin-bottom:1.5rem">Find services by name, description, or provider</p>

  <form method="GET" action="search.php">
    <div class="search-input-wrap" style="margin-bottom:1rem">
      <i class="fa-solid fa-magnifying-glass search-icon"></i>
      <input type="search" name="q" placeholder="e.g. sentiment analysis, image recognition, GPT…"
             value="<?= h($q) ?>" autofocus autocomplete="off">
    </div>
    <div style="display:flex;gap:.5rem;justify-content:center;flex-wrap:wrap;margin-bottom:1.25rem">
      <select name="usecase" style="background:var(--bg3);color:var(--text);border:1px solid var(--border);
              border-radius:8px;padding:.5rem .85rem;font-size:.88rem;font-family:var(--font-body)">
        <option value="">Any Use Case</option>
        <?php foreach ($use_cases as $uc): ?>
          <option value="<?= $uc['use_case_id'] ?>" <?= $uc_filt==$uc['use_case_id']?'selected':'' ?>>
            <?= h($uc['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-primary"><i class="fa-solid fa-magnifying-glass"></i> Search</button>
      <?php if ($searched): ?>
        <a href="search.php" class="btn btn-outline">Clear</a>
      <?php endif; ?>
    </div>
  </form>

  <!-- Quick Use Case Tags -->
  <div style="display:flex;gap:.5rem;justify-content:center;flex-wrap:wrap">
    <?php foreach ($use_cases as $uc): ?>
      <a href="search.php?usecase=<?= $uc['use_case_id'] ?>"
         style="display:inline-flex;align-items:center;gap:.35rem;padding:.3rem .75rem;
                background:var(--bg3);border:1px solid var(--border);border-radius:100px;
                font-size:.8rem;color:var(--text-muted);text-decoration:none;transition:.15s"
         onmouseover="this.style.borderColor='var(--accent)';this.style.color='var(--accent)'"
         onmouseout="this.style.borderColor='var(--border)';this.style.color='var(--text-muted)'">
        <i class="fa-solid <?= h($uc['icon']) ?>"></i> <?= h($uc['name']) ?>
      </a>
    <?php endforeach; ?>
  </div>
</div>

<?php if ($searched): ?>
  <p class="search-results-info">
    <?= count($results) ?> result<?= count($results)!=1?'s':'' ?> found
    <?= $q ? ' for &ldquo;<strong>'.h($q).'</strong>&rdquo;' : '' ?>
    <?php if ($uc_filt): $ucn = array_filter($use_cases,fn($u)=>$u['use_case_id']==$uc_filt); $ucn = reset($ucn); ?>
      in use case <strong><?= $ucn?h($ucn['name']):'?' ?></strong>
    <?php endif; ?>
  </p>

  <?php if (empty($results)): ?>
    <div class="no-results">
      <i class="fa-solid fa-face-frown"></i>
      <p>No services found. Try different keywords or <a href="search.php">clear your search</a>.</p>
    </div>
  <?php else: ?>
    <div class="cards-grid">
    <?php foreach ($results as $svc): ?>
      <div class="card">
        <div class="card-header">
          <div class="card-icon <?= h($svc['logo_class']) ?>"><i class="fa-solid fa-cloud"></i></div>
          <div class="card-badges">
            <span class="badge <?= $cat_badge[$svc['category']] ?? '' ?>"><?= h($svc['category']) ?></span>
            <?php if ($svc['free_tier']): ?><span class="badge badge-free">Free Tier</span><?php endif; ?>
          </div>
        </div>
        <h3><?= h($svc['service_name']) ?></h3>
        <span class="badge badge-prov"><?= h($svc['provider_name']) ?></span>
        <p style="margin-top:.5rem">
          <?php
          // Highlight search term in description
          $desc = mb_substr($svc['description'],0,120).'…';
          if ($q) {
              $esc = preg_quote(h($q),'#');
              $desc = preg_replace("#($esc)#i","<mark style='background:rgba(29,122,252,.25);color:var(--accent);'>$1</mark>",h($desc));
          } else {
              $desc = h($desc);
          }
          echo $desc;
          ?>
        </p>
        <div class="card-footer">
          <a href="service.php?id=<?= $svc['service_id'] ?>" class="btn btn-sm btn-primary">View</a>
          <span style="font-size:.78rem;color:var(--text-muted)"><?= h($svc['pricing_model']) ?></span>
        </div>
      </div>
    <?php endforeach; ?>
    </div>
  <?php endif; ?>

<?php else: ?>
  <div style="text-align:center;padding:3rem;color:var(--text-muted)">
    <i class="fa-solid fa-magnifying-glass" style="font-size:2.5rem;display:block;margin-bottom:1rem;color:var(--border)"></i>
    Enter a keyword above, or pick a use case tag to explore services.
  </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
