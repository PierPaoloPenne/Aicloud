<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

// Validate integer ID
$id = isset($_GET['id']) && ctype_digit($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) { header('Location: catalogue.php'); exit; }

$pdo = get_db();

// Fetch service + provider — parameterised
$stmt = $pdo->prepare(
  'SELECT s.*, p.name AS provider_name, p.logo_class, p.website_url,
          p.founded_year, p.hq_country
   FROM services s JOIN providers p ON s.provider_id = p.provider_id
   WHERE s.service_id = :id AND s.is_active = 1'
);
$stmt->execute([':id' => $id]);
$svc = $stmt->fetch();
if (!$svc) { header('Location: catalogue.php'); exit; }

// Fetch use cases for this service
$uc_stmt = $pdo->prepare(
  'SELECT uc.name, uc.icon FROM use_cases uc
   JOIN service_use_cases suc ON uc.use_case_id = suc.use_case_id
   WHERE suc.service_id = :id'
);
$uc_stmt->execute([':id' => $id]);
$use_cases = $uc_stmt->fetchAll();

// Related services (same category, different service)
$rel_stmt = $pdo->prepare(
  'SELECT s.service_id, s.service_name, p.name AS provider_name, p.logo_class
   FROM services s JOIN providers p ON s.provider_id = p.provider_id
   WHERE s.category = :cat AND s.service_id <> :id AND s.is_active = 1
   LIMIT 3'
);
$rel_stmt->execute([':cat' => $svc['category'], ':id' => $id]);
$related = $rel_stmt->fetchAll();

$cat_badge = [
  'NLP'=>'badge-nlp','Vision'=>'badge-vision','Speech'=>'badge-speech',
  'ML Platform'=>'badge-ml','Data Analytics'=>'badge-data',
  'Automation'=>'badge-auto','Security'=>'badge-security','Generative AI'=>'badge-genai'
];

$page_title = $svc['service_name'];
include 'includes/header.php';
?>

<div style="margin-bottom:1rem">
  <a href="catalogue.php" class="btn btn-sm btn-outline"><i class="fa-solid fa-arrow-left"></i> Back to Catalogue</a>
</div>

<div class="detail-grid">
  <!-- LEFT: Main content -->
  <div>
    <div style="display:flex;align-items:center;gap:1rem;margin-bottom:1rem">
      <div style="font-size:2rem" class="<?= h($svc['logo_class']) ?>"><i class="fa-solid fa-cloud-bolt"></i></div>
      <div>
        <h1 style="font-size:1.55rem;margin-bottom:.3rem"><?= h($svc['service_name']) ?></h1>
        <div style="display:flex;gap:.5rem;flex-wrap:wrap">
          <span class="badge <?= $cat_badge[$svc['category']] ?? '' ?>"><?= h($svc['category']) ?></span>
          <span class="badge badge-prov"><?= h($svc['provider_name']) ?></span>
          <?php if ($svc['free_tier']): ?><span class="badge badge-free">Free Tier Available</span><?php endif; ?>
        </div>
      </div>
    </div>

    <div style="background:var(--bg3);border:1px solid var(--border);border-radius:var(--radius-lg);padding:1.5rem;margin-bottom:1.5rem">
      <h3 style="margin-bottom:.75rem;font-size:.9rem;color:var(--text-muted);letter-spacing:.05em">ABOUT THIS SERVICE</h3>
      <p style="line-height:1.8;color:var(--text)"><?= h($svc['description']) ?></p>
    </div>

    <?php if (!empty($use_cases)): ?>
    <div style="margin-bottom:1.5rem">
      <h3 style="font-size:1rem;margin-bottom:.85rem">Common Use Cases</h3>
      <div style="display:flex;flex-wrap:wrap;gap:.6rem">
        <?php foreach ($use_cases as $uc): ?>
          <a href="catalogue.php" style="display:inline-flex;align-items:center;gap:.4rem;
             background:var(--bg3);border:1px solid var(--border);border-radius:8px;
             padding:.45rem .9rem;font-size:.84rem;color:var(--text);text-decoration:none">
            <i class="fa-solid <?= h($uc['icon']) ?>" style="color:var(--accent)"></i>
            <?= h($uc['name']) ?>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($related)): ?>
    <div>
      <h3 style="font-size:1rem;margin-bottom:.85rem">Related Services</h3>
      <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:.75rem">
        <?php foreach ($related as $r): ?>
          <a href="service.php?id=<?= $r['service_id'] ?>" class="card" style="text-decoration:none;padding:1rem">
            <div class="<?= h($r['logo_class']) ?>" style="font-size:1.3rem;margin-bottom:.4rem"><i class="fa-solid fa-cloud"></i></div>
            <div style="font-size:.88rem;font-weight:600"><?= h($r['service_name']) ?></div>
            <div style="font-size:.78rem;color:var(--text-muted)"><?= h($r['provider_name']) ?></div>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>

  <!-- RIGHT: Meta panel -->
  <div>
    <div class="detail-meta">
      <h3 style="font-size:.85rem;color:var(--text-muted);letter-spacing:.08em;margin-bottom:1rem;text-transform:uppercase">Service Details</h3>
      <div class="meta-row"><span class="meta-label">Provider</span>
        <a href="catalogue.php?provider=<?= $svc['provider_id'] ?>" class="meta-val <?= h($svc['logo_class']) ?>"><?= h($svc['provider_name']) ?></a></div>
      <div class="meta-row"><span class="meta-label">Category</span><span class="meta-val"><?= h($svc['category']) ?></span></div>
      <div class="meta-row"><span class="meta-label">Pricing Model</span><span class="meta-val"><?= h($svc['pricing_model']) ?></span></div>
      <?php if ($svc['price_from_usd']): ?>
      <div class="meta-row"><span class="meta-label">Starting Price</span>
        <span class="meta-val price-highlight">$<?= number_format($svc['price_from_usd'],4) ?><br>
        <small style="font-family:var(--font-body);color:var(--text-muted);font-size:.75rem"><?= h($svc['price_unit'] ?? '') ?></small></span></div>
      <?php endif; ?>
      <div class="meta-row"><span class="meta-label">Free Tier</span>
        <span class="meta-val"><?= $svc['free_tier'] ? '<i class="fa-solid fa-check compare-check"></i> Yes' : '<i class="fa-solid fa-xmark compare-cross"></i> No' ?></span></div>
      <?php if ($svc['launch_year']): ?>
      <div class="meta-row"><span class="meta-label">Launched</span><span class="meta-val"><?= h($svc['launch_year']) ?></span></div>
      <?php endif; ?>
    </div>

    <div class="detail-meta" style="margin-top:1rem">
      <h3 style="font-size:.85rem;color:var(--text-muted);letter-spacing:.08em;margin-bottom:1rem;text-transform:uppercase">Provider Info</h3>
      <div class="meta-row"><span class="meta-label">Company</span><span class="meta-val"><?= h($svc['provider_name']) ?></span></div>
      <div class="meta-row"><span class="meta-label">Country</span><span class="meta-val"><?= h($svc['hq_country']) ?></span></div>
      <div class="meta-row"><span class="meta-label">Founded</span><span class="meta-val"><?= h($svc['founded_year']) ?></span></div>
      <?php if ($svc['website_url']): ?>
      <div class="meta-row"><span class="meta-label">Website</span>
        <a href="<?= h($svc['website_url']) ?>" target="_blank" rel="noopener" class="meta-val" style="color:var(--accent)">
          Visit <i class="fa-solid fa-arrow-up-right-from-square" style="font-size:.75rem"></i></a></div>
      <?php endif; ?>
    </div>

    <?php if (is_logged_in()): ?>
    <div style="margin-top:1rem;display:flex;gap:.5rem">
      <a href="admin/edit_service.php?id=<?= $svc['service_id'] ?>" class="btn btn-outline btn-sm">
        <i class="fa-solid fa-pen"></i> Edit
      </a>
    </div>
    <?php endif; ?>
  </div>
</div>

<?php include 'includes/footer.php'; ?>
