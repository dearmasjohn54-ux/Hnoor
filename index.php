<?php
$bodyClass = 'home';
require __DIR__ . '/includes/header.php';
$banners = rows('SELECT * FROM banners WHERE active=1 ORDER BY sort_order, id');
if (!$banners) $banners = [['title' => brand(), 'subtitle' => setting('tagline'), 'button_text' => 'Shop the collection', 'link' => 'shop.php', 'image' => '', 'height' => 480]];
$featured = rows('SELECT * FROM products WHERE active=1 AND featured=1 ORDER BY id DESC LIMIT 8');
$latest = rows('SELECT * FROM products WHERE active=1 ORDER BY id DESC LIMIT 8');
?>
<section class="hero" data-slides>
  <?php foreach ($banners as $i => $b):
    $h = max(320, min(800, (int)($b['height'] ?? 560))); $fit = ($b['image_fit'] ?? 'cover') === 'contain' ? 'contain' : 'cover';
    $x = max(0, min(100, (int)($b['image_x'] ?? 50))); $y = max(0, min(100, (int)($b['image_y'] ?? 50))); $z = max(50, min(200, (int)($b['image_zoom'] ?? 100))) / 100;
    $has = !empty($b['image']); $lk = safe_link($b['link'] ?? '') ?: 'shop.php'; ?>
  <div class="slide <?= $i === 0 ? 'active' : '' ?>" style="--bh:<?= $h ?>px">
    <div class="wrap hero-grid<?= $has ? '' : ' no-img' ?>">
      <div class="hero-text">
        <h1><?= e($b['title']) ?></h1>
        <p><?= e($b['subtitle']) ?></p>
        <a class="btn gold" href="<?= e(link_url($lk)) ?>"><?= e($b['button_text'] ?: 'Shop now') ?></a>
      </div>
      <?php if ($has): ?><div class="hero-img"><img src="<?= e(img($b['image'])) ?>" alt="<?= e($b['title']) ?>" style="object-fit:<?= $fit ?>;object-position:<?= $x ?>% <?= $y ?>%;transform-origin:<?= $x ?>% <?= $y ?>%;--z:<?= $z ?>"></div><?php endif; ?>
    </div>
  </div>
  <?php endforeach; ?>
  <?php if (count($banners) > 1): ?><div class="dots"><?php foreach ($banners as $i => $b): ?><button aria-label="Slide <?= $i + 1 ?>" class="<?= $i === 0 ? 'on' : '' ?>"></button><?php endforeach; ?></div><?php endif; ?>
</section>

<section class="trust"><div class="wrap grid">
  <div><b>Cash on delivery</b><span>Pay when it arrives</span></div>
  <div><b>Secure payments</b><span>JazzCash, Easypaisa, bank</span></div>
  <div><b>Careful packaging</b><span>Gift-ready every time</span></div>
  <div><b>Fast support</b><span>We reply on WhatsApp</span></div>
</div></section>

<?php if ($cats): ?>
<section class="section"><div class="wrap">
  <h2 class="reveal">Shop by category</h2>
  <div class="cat-grid">
    <?php foreach ($cats as $c): ?>
    <a class="cat reveal" href="<?= url('shop.php?c=' . e($c['slug'])) ?>"><img loading="lazy" src="<?= e(img($c['image'])) ?>" alt=""><span><?= e($c['name']) ?></span></a>
    <?php endforeach; ?>
  </div>
</div></section>
<?php endif; ?>

<?php if ($featured): ?>
<section class="section tint"><div class="wrap">
  <h2 class="reveal">Featured pieces</h2>
  <div class="product-grid"><?php foreach ($featured as $p) echo product_card($p); ?></div>
</div></section>
<?php endif; ?>

<section class="section"><div class="wrap">
  <h2 class="reveal">New arrivals</h2>
  <?php if ($latest): ?><div class="product-grid"><?php foreach ($latest as $p) echo product_card($p); ?></div>
  <?php else: ?><p class="muted">Products will appear here once you add them from the admin panel.</p><?php endif; ?>
  <p class="center"><a class="btn outline" href="<?= url('shop.php') ?>">View all jewellery</a></p>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
