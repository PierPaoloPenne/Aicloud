<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

$pdo = get_db();

// Provider overview with counts
$providers = $pdo->query(
  'SELECT p.provider_id, p.name, p.logo_class, p.hq_country, p.founded_year, p.website_url,
          COUNT(s.service_id)                               AS total_services,
          SUM(s.free_tier)                                  AS free_tier_count,
          GROUP_CONCAT(DISTINCT s.category ORDER BY s.category SEPARATOR ", ") AS categories,
          MIN(s.price_from_usd)                             AS min_price
   FROM providers p LEFT JOIN services s ON p.provider_id = s.provider_id AND s.is_active=1
   GROUP BY p.provider_id ORDER BY total_services DESC'
)->fetchAll();

// Services grouped by provider for table
$all_svcs = $pdo->query(
  'SELECT s.service_id, s.service_name, s.category, s.pricing_model,
          s.price_from_usd, s.price_unit, s.free_tier,
          p.name AS provider_name, p.logo_class
   FROM services s JOIN providers p ON s.provider_id = p.provider_id
   WHERE s.is_active = 1
   ORDER BY p.name, s.category, s.service_name'
)->fetchAll();

$cat_badge = [
  'NLP'=>'badge-nlp','Vision'=>'badge-vision','Speech'=>'badge-speech',
  'ML Platform'=>'badge-ml','Data Analytics'=>'badge-data',
  'Automation'=>'badge-auto','Security'=>'badge-security','Generative AI'=>'badge-genai'
];

$page_title = 'Compare Providers';
include 'includes/header.php';
?>

<h1 style="font-size:1.75rem;margin-bottom:.5rem">Provider Comparison</h1>
<p style="color:var(--text-muted);margin-bottom:2rem">Side-by-side overview of AI services across leading cloud providers.</p>

<!-- PROVIDER CARDS -->
<div class="cards-grid" style="margin-bottom:2.5rem">
<?php foreach ($providers as $p): ?>
  <div class="card">
    <div style="font-size:2rem;margin-bottom:.75rem" class="<?= h($p['logo_class']) ?>">
      <i class="fa-solid fa-cloud-bolt"></i>
    </div>
    <h3 style="margin-bottom:.5rem"><?= h($p['name']) ?></h3>
    <div style="font-size:.82rem;color:var(--text-muted);margin-bottom:.85rem">
      <?= h($p['hq_country']) ?> &bull; Est. <?= h($p['founded_year']) ?>
    </div>
    <div style="display:flex;flex-direction:column;gap:.4rem;font-size:.85rem;margin-bottom:1rem">
      <div><span style="color:var(--text-muted)">Services:</span>
           <strong style="color:var(--accent);font-family:var(--font-head)"><?= $p['total_services'] ?></strong></div>
      <div><span style="color:var(--text-muted)">Free tier available:</span>
           <strong><?= $p['free_tier_count'] ?? 0 ?> service<?= ($p['free_tier_count']??0)!=1?'s':'' ?></strong></div>
      <?php if ($p['min_price']): ?>
      <div><span style="color:var(--text-muted)">Starting from:</span>
           <strong style="color:var(--accent2)">$<?= number_format($p['min_price'],4) ?></strong></div>
      <?php endif; ?>
    </div>
    <?php if ($p['categories']): ?>
    <div style="font-size:.78rem;color:var(--text-muted)">
      <i class="fa-solid fa-tags" style="margin-right:.3rem"></i><?= h($p['categories']) ?>
    </div>
    <?php endif; ?>
    <div class="card-footer" style="margin-top:1rem">
      <a href="catalogue.php?provider=<?= $p['provider_id'] ?>" class="btn btn-sm btn-primary">View Services</a>
      <?php if ($p['website_url']): ?>
        <a href="<?= h($p['website_url']) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline">
          Website <i class="fa-solid fa-arrow-up-right-from-square" style="font-size:.7rem"></i></a>
      <?php endif; ?>
    </div>
  </div>
<?php endforeach; ?>
</div>

<div class="section-divider"></div>

<!-- FULL COMPARISON TABLE -->
<div class="section-head"><h2>All Services — Comparison Table</h2></div>

<div class="table-wrap">
  <table>
    <thead>
      <tr>
        <th>Service</th>
        <th>Provider</th>
        <th>Category</th>
        <th>Pricing Model</th>
        <th>Starting Price (USD)</th>
        <th>Free Tier</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($all_svcs as $svc): ?>
      <tr>
        <td><a href="service.php?id=<?= $svc['service_id'] ?>"><?= h($svc['service_name']) ?></a></td>
        <td>
          <span class="<?= h($svc['logo_class']) ?>"><i class="fa-solid fa-circle" style="font-size:.6rem"></i></span>
          <?= h($svc['provider_name']) ?>
        </td>
        <td><span class="badge <?= $cat_badge[$svc['category']] ?? '' ?>"><?= h($svc['category']) ?></span></td>
        <td style="font-size:.82rem;color:var(--text-muted)"><?= h($svc['pricing_model']) ?></td>
        <td class="price-highlight">
          <?= $svc['price_from_usd'] ? '$'.number_format($svc['price_from_usd'],4) : '–' ?>
          <?php if ($svc['price_unit']): ?>
            <div style="font-size:.72rem;color:var(--text-muted);font-family:var(--font-body)"><?= h($svc['price_unit']) ?></div>
          <?php endif; ?>
        </td>
        <td>
          <?php if ($svc['free_tier']): ?>
            <i class="fa-solid fa-check compare-check"></i>
          <?php else: ?>
            <i class="fa-solid fa-xmark compare-cross"></i>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php include 'includes/footer.php'; ?>
