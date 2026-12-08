<?php
require_once __DIR__ . '/includes/functions.php';
$slug = $_GET['c'] ?? ''; $q = trim($_GET['q'] ?? ''); $sort = $_GET['sort'] ?? 'new'; $page = max(1, (int)($_GET['p'] ?? 1)); $per = 12;
$cat = $slug ? row('SELECT * FROM categories WHERE slug=? AND active=1', 's', [$slug]) : null;
$where = 'WHERE active=1'; $t = ''; $pr = [];
if ($cat) { $where .= ' AND category_id=?'; $t .= 'i'; $pr[] = $cat['id']; }
if ($q !== '') { $where .= ' AND (name LIKE ? OR material LIKE ?)'; $t .= 'ss'; $pr[] = "%$q%"; $pr[] = "%$q%"; }
$order = ['new' => 'id DESC', 'low' => 'IF(sale_price>0 AND sale_price<price,sale_price,price) ASC', 'high' => 'IF(sale_price>0 AND sale_price<price,sale_price,price) DESC'][$sort] ?? 'id DESC';
$total = (int)val("SELECT COUNT(*) FROM products $where", $t, $pr);
$pages = max(1, (int)ceil($total / $per));
$items = rows("SELECT * FROM products $where ORDER BY $order LIMIT $per OFFSET " . (($page - 1) * $per), $t, $pr);
$title = $cat ? $cat['name'] : ($q ? 'Search: ' . $q : 'Shop all');
require __DIR__ . '/includes/header.php';
$qs = fn($o = []) => '?' . http_build_query(array_filter(array_merge(['c' => $slug, 'q' => $q, 'sort' => $sort], $o), fn($v) => $v !== '' && $v !== null));
?>
<section class="page-head"><div class="wrap"><h1><?= e($title) ?></h1><p class="muted"><?= $total ?> piece<?= $total == 1 ? '' : 's' ?></p></div></section>
<section class="section tight"><div class="wrap">
  <div class="filters">
    <div class="chips"><a class="<?= !$cat ? 'on' : '' ?>" href="<?= url('shop.php') ?>">All</a><?php foreach ($cats as $c): ?><a class="<?= $cat && $cat['id'] == $c['id'] ? 'on' : '' ?>" href="<?= url('shop.php?c=' . e($c['slug'])) ?>"><?= e($c['name']) ?></a><?php endforeach; ?></div>
    <form method="get"><input type="hidden" name="c" value="<?= e($slug) ?>"><input type="hidden" name="q" value="<?= e($q) ?>">
      <select name="sort" data-autosubmit aria-label="Sort"><option value="new" <?= $sort == 'new' ? 'selected' : '' ?>>Newest</option><option value="low" <?= $sort == 'low' ? 'selected' : '' ?>>Price: low to high</option><option value="high" <?= $sort == 'high' ? 'selected' : '' ?>>Price: high to low</option></select></form>
  </div>
  <?php if ($items): ?><div class="product-grid"><?php foreach ($items as $p) echo product_card($p); ?></div>
  <?php else: ?><div class="empty"><h3>No jewellery found</h3><p class="muted">Try another category or search term.</p><a class="btn outline" href="<?= url('shop.php') ?>">Clear filters</a></div><?php endif; ?>
  <?php if ($pages > 1): ?><div class="pager"><?php for ($i = 1; $i <= $pages; $i++): ?><a class="<?= $i == $page ? 'on' : '' ?>" href="<?= url('shop.php') . e($qs(['p' => $i])) ?>"><?= $i ?></a><?php endfor; ?></div><?php endif; ?>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
