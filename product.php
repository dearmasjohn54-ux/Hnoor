<?php
require_once __DIR__ . '/includes/functions.php';
$p = row('SELECT p.*, c.name AS cat_name, c.slug AS cat_slug FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.slug=? AND p.active=1', 's', [$_GET['s'] ?? '']);
if (!$p) { http_response_code(404); $title = 'Not found'; require __DIR__ . '/includes/header.php'; echo '<section class="section"><div class="wrap empty"><h1>Product not found</h1><a class="btn outline" href="' . url('shop.php') . '">Back to shop</a></div></section>'; require __DIR__ . '/includes/footer.php'; exit; }
$title = $p['name']; $metaDesc = mb_substr(strip_tags($p['description']), 0, 150);
$related = $p['category_id'] ? rows('SELECT * FROM products WHERE active=1 AND category_id=? AND id<>? ORDER BY RAND() LIMIT 4', 'ii', [$p['category_id'], $p['id']]) : [];
require __DIR__ . '/includes/header.php';
$has = $p['sale_price'] > 0 && $p['sale_price'] < $p['price'];
?>
<section class="section tight"><div class="wrap product">
  <div class="gallery reveal"><img src="<?= e(img($p['image'])) ?>" alt="<?= e($p['name']) ?>"></div>
  <div class="info reveal">
    <p class="muted small"><a href="<?= url('shop.php') ?>">Shop</a><?php if ($p['cat_name']): ?> / <a href="<?= url('shop.php?c=' . e($p['cat_slug'])) ?>"><?= e($p['cat_name']) ?></a><?php endif; ?></p>
    <h1><?= e($p['name']) ?></h1>
    <p class="price big"><?= money(price_of($p)) ?> <?php if ($has): ?><s><?= money($p['price']) ?></s><?php endif; ?></p>
    <p class="desc"><?= nl2br(e($p['description'])) ?></p>
    <?php if ($p['material']): ?><p><b>Material:</b> <?= e($p['material']) ?></p><?php endif; ?>
    <?php if ($p['stock'] > 0): ?>
      <p class="small <?= $p['stock'] <= 5 ? 'warn' : 'muted' ?>"><?= $p['stock'] <= 5 ? 'Only ' . (int)$p['stock'] . ' left' : 'In stock' ?></p>
      <form method="post" action="<?= url('cart.php') ?>" class="buy"><?= csrf_field() ?><input type="hidden" name="action" value="add"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
        <div class="qty"><button type="button" data-q="-1">-</button><input name="qty" type="number" value="1" min="1" max="<?= (int)$p['stock'] ?>"><button type="button" data-q="1">+</button></div>
        <button class="btn gold">Add to cart</button></form>
    <?php else: ?><p class="badge dark inline">Sold out</p><?php endif; ?>
  </div>
</div></section>
<?php if ($related): ?><section class="section tint"><div class="wrap"><h2>You may also like</h2><div class="product-grid"><?php foreach ($related as $r) echo product_card($r); ?></div></div></section><?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
