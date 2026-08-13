<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

$pdo = get_db();

// Stats
$stats = $pdo->query('SELECT
  (SELECT COUNT(*) FROM services  WHERE is_active=1) AS svc_count,
  (SELECT COUNT(*) FROM providers)                   AS prov_count,
  (SELECT COUNT(*) FROM use_cases)                   AS uc_count,
  (SELECT COUNT(DISTINCT category) FROM services)    AS cat_count
')->fetch();

// Latest 6 services
$latest = $pdo->query(
  'SELECT s.service_id, s.service_name, s.category, s.description, s.free_tier,
          s.pricing_model, p.name AS provider_name, p.logo_class
   FROM services s JOIN providers p ON s.provider_id = p.provider_id
   WHERE s.is_active = 1
   ORDER BY s.created_at DESC LIMIT 6'
)->fetchAll();

// Provider summary
$providers = $pdo->query(
  'SELECT p.provider_id, p.name, p.logo_class, COUNT(s.service_id) AS svc_count
   FROM providers p LEFT JOIN services s ON p.provider_id = s.provider_id AND s.is_active=1
   GROUP BY p.provider_id ORDER BY svc_count DESC'
)->fetchAll();

$page_title = 'Home';
$cat_badge = [
  'NLP'=>'badge-nlp','Vision'=>'badge-vision','Speech'=>'badge-speech',
  'ML Platform'=>'badge-ml','Data Analytics'=>'badge-data',
  'Automation'=>'badge-auto','Security'=>'badge-security','Generative AI'=>'badge-genai'
];
include 'includes/header.php';
?>

<!-- HERO -->
<section class="hero">
  <div class="hero-eyebrow">AI Cloud Services Catalogue</div>
  <h1>Discover the <span>Intelligence</span><br>Behind the Cloud</h1>
  <p>Explore, compare, and evaluate AI-powered services from AWS, Azure, Google Cloud, IBM, and OpenAI.</p>
  <div class="hero-cta">
    <a href="catalogue.php" class="btn btn-primary"><i class="fa-solid fa-grid-2"></i> Browse Catalogue</a>
    <a href="compare.php"   class="btn btn-outline"><i class="fa-solid fa-arrows-left-right"></i> Compare Providers</a>
    <a href="search.php"    class="btn btn-outline"><i class="fa-solid fa-magnifying-glass"></i> Search</a>
  </div>
</section>

<!-- STATS -->
<div class="stats-row">
  <div class="stat-card"><div class="stat-val"><?= $stats['svc_count'] ?></div><div class="stat-lbl">AI Services</div></div>
  <div class="stat-card"><div class="stat-val"><?= $stats['prov_count'] ?></div><div class="stat-lbl">Cloud Providers</div></div>
  <div class="stat-card"><div class="stat-val"><?= $stats['uc_count'] ?></div><div class="stat-lbl">Use Cases</div></div>
  <div class="stat-card"><div class="stat-val"><?= $stats['cat_count'] ?></div><div class="stat-lbl">Categories</div></div>
</div>

<!-- LATEST SERVICES -->
<div class="section-head">
  <h2>Latest Services</h2>
  <a href="catalogue.php" class="btn btn-sm btn-outline">View All</a>
</div>
<div class="cards-grid">
<?php foreach ($latest as $svc): ?>
  <div class="card" data-name="<?= h($svc['service_name']) ?>">
    <div class="card-header">
      <div class="card-icon <?= h($svc['logo_class']) ?>">
        <i class="fa-solid fa-cloud"></i>
      </div>
      <div class="card-badges">
        <span class="badge <?= $cat_badge[$svc['category']] ?? '' ?>"><?= h($svc['category']) ?></span>
        <?php if ($svc['free_tier']): ?>
          <span class="badge badge-free">Free Tier</span>
        <?php endif; ?>
      </div>
    </div>
    <h3><?= h($svc['service_name']) ?></h3>
    <span class="badge badge-prov"><?= h($svc['provider_name']) ?></span>
    <p style="margin-top:.6rem"><?= h(mb_substr($svc['description'],0,110)) ?>…</p>
    <div class="card-footer">
      <a href="service.php?id=<?= $svc['service_id'] ?>" class="btn btn-sm btn-primary">View Details</a>
      <span style="font-size:.78rem;color:var(--text-muted)"><?= h($svc['pricing_model']) ?></span>
    </div>
  </div>
<?php endforeach; ?>
</div>

<div class="section-divider"></div>

<!-- PROVIDERS -->
<div class="section-head"><h2>Cloud Providers</h2></div>
<div class="cards-grid">
<?php foreach ($providers as $p): ?>
  <a href="catalogue.php?provider=<?= $p['provider_id'] ?>" class="card" style="text-decoration:none">
    <div style="font-size:2.2rem; margin-bottom:.5rem" class="<?= h($p['logo_class']) ?>">
      <i class="fa-solid fa-cloud-bolt"></i>
    </div>
    <h3><?= h($p['name']) ?></h3>
    <p><?= $p['svc_count'] ?> AI service<?= $p['svc_count']!=1?'s':'' ?> in catalogue</p>
  </a>
<?php endforeach; ?>
</div>

<?php include 'includes/footer.php'; ?>
