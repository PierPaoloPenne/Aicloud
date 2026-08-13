<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

$pdo = get_db();

// ── Validated filter inputs (all via prepared statements) ──
$allowed_categories = ['NLP','Vision','Speech','ML Platform','Data Analytics','Automation','Security','Generative AI'];
$allowed_pricing    = ['Pay-as-you-go','Subscription','Free Tier + PAYG','Custom/Enterprise'];

$cat      = (isset($_GET['category']) && in_array($_GET['category'], $allowed_categories, true)) ? $_GET['category'] : '';
$prov_id  = isset($_GET['provider'])  && ctype_digit($_GET['provider'])  ? (int)$_GET['provider'] : 0;
$pricing  = (isset($_GET['pricing'])  && in_array($_GET['pricing'], $allowed_pricing, true))    ? $_GET['pricing']  : '';
$free     = isset($_GET['free']) && $_GET['free'] === '1' ? 1 : null;

// ── Pagination ──
$per_page = 9;
$page     = isset($_GET['p']) && ctype_digit($_GET['p']) ? max(1,(int)$_GET['p']) : 1;
$offset   = ($page-1) * $per_page;

// ── Build query with PDO (no interpolation of user input) ──
$where = ['s.is_active = 1'];
$params = [];
if ($cat)     { $where[] = 's.category = :cat';             $params[':cat']     = $cat; }
if ($prov_id) { $where[] = 's.provider_id = :prov';         $params[':prov']    = $prov_id; }
if ($pricing) { $where[] = 's.pricing_model = :pricing';    $params[':pricing'] = $pricing; }
if ($free !== null) { $where[] = 's.free_tier = :free';     $params[':free']    = $free; }

$where_sql = implode(' AND ', $where);

// Count for pagination
$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM services s WHERE $where_sql");
$count_stmt->execute($params);
$total = (int)$count_stmt->fetchColumn();
$total_pages = max(1, (int)ceil($total / $per_page));

// Fetch page
$stmt = $pdo->prepare(
  "SELECT s.service_id, s.service_name, s.category, s.description,
          s.pricing_model, s.price_from_usd, s.price_unit, s.free_tier,
          p.name AS provider_name, p.logo_class
   FROM services s JOIN providers p ON s.provider_id = p.provider_id
   WHERE $where_sql
   ORDER BY p.name, s.service_name
   LIMIT :limit OFFSET :offset"
);
foreach ($params as $k => $v) $stmt->bindValue($k, $v);
$stmt->bindValue(':limit',  $per_page, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset,   PDO::PARAM_INT);
$stmt->execute();
$services = $stmt->fetchAll();

// Filter options
$providers   = $pdo->query('SELECT provider_id, name FROM providers ORDER BY name')->fetchAll();

$cat_badge = [
  'NLP'=>'badge-nlp','Vision'=>'badge-vision','Speech'=>'badge-speech',
  'ML Platform'=>'badge-ml','Data Analytics'=>'badge-data',
  'Automation'=>'badge-auto','Security'=>'badge-security','Generative AI'=>'badge-genai'
];

$page_title = 'Catalogue';
include 'includes/header.php';

// Build query string for pagination links
function qs($extra=[]){
  $base = [];
  foreach(['category','provider','pricing','free'] as $k){
    if(!empty($_GET[$k])) $base[$k] = $_GET[$k];
  }
  return http_build_query(array_merge($base,$extra));
}
?>

<h1 style="font-size:1.75rem;margin-bottom:1.5rem">AI Services Catalogue</h1>

<!-- FILTER BAR -->
<form class="filter-bar" method="GET">
  <div class="form-group">
    <label>Category</label>
    <select name="category">
      <option value="">All Categories</option>
      <?php foreach ($allowed_categories as $c): ?>
        <option value="<?= h($c) ?>" <?= $cat===$c?'selected':'' ?>><?= h($c) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="form-group">
    <label>Provider</label>
    <select name="provider">
      <option value="">All Providers</option>
      <?php foreach ($providers as $pr): ?>
        <option value="<?= $pr['provider_id'] ?>" <?= $prov_id==$pr['provider_id']?'selected':'' ?>><?= h($pr['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="form-group">
    <label>Pricing</label>
    <select name="pricing">
      <option value="">All Pricing</option>
      <?php foreach ($allowed_pricing as $pr): ?>
        <option value="<?= h($pr) ?>" <?= $pricing===$pr?'selected':'' ?>><?= h($pr) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="form-group" style="min-width:120px">
    <label>Free Tier</label>
    <select name="free">
      <option value="">Any</option>
      <option value="1" <?= $free===1?'selected':'' ?>>Yes</option>
    </select>
  </div>
  <div>
    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-filter"></i> Filter</button>
    <a href="catalogue.php" class="btn btn-outline" style="margin-left:.4rem">Reset</a>
  </div>
</form>

<div class="section-head">
  <h2>Services</h2>
  <span class="count"><?= $total ?> result<?= $total!=1?'s':'' ?></span>
</div>

<?php if (empty($services)): ?>
  <div class="no-results">
    <i class="fa-solid fa-circle-xmark"></i>
    <p>No services match your filters. <a href="catalogue.php">Reset filters</a></p>
  </div>
<?php else: ?>

<div class="cards-grid">
<?php foreach ($services as $svc): ?>
  <div class="card" data-name="<?= h($svc['service_name']) ?>">
    <div class="card-header">
      <div class="card-icon <?= h($svc['logo_class']) ?>"><i class="fa-solid fa-cloud"></i></div>
      <div class="card-badges">
        <span class="badge <?= $cat_badge[$svc['category']] ?? '' ?>"><?= h($svc['category']) ?></span>
        <?php if ($svc['free_tier']): ?><span class="badge badge-free">Free Tier</span><?php endif; ?>
      </div>
    </div>
    <h3><?= h($svc['service_name']) ?></h3>
    <span class="badge badge-prov"><?= h($svc['provider_name']) ?></span>
    <p style="margin-top:.6rem"><?= h(mb_substr($svc['description'],0,100)) ?>…</p>
    <div class="card-footer">
      <a href="service.php?id=<?= $svc['service_id'] ?>" class="btn btn-sm btn-primary">Details</a>
      <?php if ($svc['price_from_usd']): ?>
        <span style="font-size:.78rem;color:var(--accent);font-family:var(--font-head)">
          From $<?= number_format($svc['price_from_usd'],4) ?>
        </span>
      <?php endif; ?>
    </div>
  </div>
<?php endforeach; ?>
</div>

<!-- PAGINATION -->
<?php if ($total_pages > 1): ?>
<div class="pagination">
  <?php if ($page > 1): ?><a href="?<?= qs(['p'=>$page-1]) ?>">&#8592; Prev</a><?php endif; ?>
  <?php for ($i=1;$i<=$total_pages;$i++): ?>
    <?php if ($i===$page): ?>
      <span class="current"><?= $i ?></span>
    <?php else: ?>
      <a href="?<?= qs(['p'=>$i]) ?>"><?= $i ?></a>
    <?php endif; ?>
  <?php endfor; ?>
  <?php if ($page < $total_pages): ?><a href="?<?= qs(['p'=>$page+1]) ?>">Next &#8594;</a><?php endif; ?>
</div>
<?php endif; ?>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
