<?php
require_once __DIR__ . '/includes/functions.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = $_POST['action'] ?? ''; $id = (int)($_POST['id'] ?? 0); $qty = max(1, (int)($_POST['qty'] ?? 1));
    $p = $id ? row('SELECT id, stock, active FROM products WHERE id=?', 'i', [$id]) : null;
    if ($a === 'add' && $p && $p['active'] && $p['stock'] > 0) {
        $_SESSION['cart'][$id] = min(($_SESSION['cart'][$id] ?? 0) + $qty, (int)$p['stock']);
        flash('Added to your cart.'); back();
    } elseif ($a === 'update' && $p) {
        $_SESSION['cart'][$id] = min($qty, max(1, (int)$p['stock']));
    } elseif ($a === 'remove') { unset($_SESSION['cart'][$id]); flash('Item removed.'); }
    redirect('cart.php');
}
$title = 'Your cart'; $cart = cart_data();
require __DIR__ . '/includes/header.php';
?>
<section class="page-head"><div class="wrap"><h1>Your cart</h1></div></section>
<section class="section tight"><div class="wrap">
<?php if (!$cart['items']): ?><div class="empty"><h3>Your cart is empty</h3><p class="muted">Add a piece you love and it will show up here.</p><a class="btn gold" href="<?= url('shop.php') ?>">Start shopping</a></div>
<?php else: ?>
<div class="cart-layout">
  <div class="cart-list">
  <?php foreach ($cart['items'] as $i): ?>
    <div class="cart-row">
      <img src="<?= e(img($i['image'])) ?>" alt="">
      <div class="grow"><a href="<?= url('product.php?s=' . e($i['slug'])) ?>"><b><?= e($i['name']) ?></b></a><p class="muted small"><?= money($i['unit']) ?> each</p>
        <form method="post" class="qty-form"><?= csrf_field() ?><input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= (int)$i['id'] ?>">
          <div class="qty"><button type="button" data-q="-1">-</button><input name="qty" type="number" value="<?= (int)$i['qty'] ?>" min="1" max="<?= (int)$i['stock'] ?>"><button type="button" data-q="1">+</button></div>
          <button class="link">Update</button></form></div>
      <div class="right"><b><?= money($i['line']) ?></b>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="remove"><input type="hidden" name="id" value="<?= (int)$i['id'] ?>"><button class="link danger">Remove</button></form></div>
    </div>
  <?php endforeach; ?>
  </div>
  <aside class="summary"><h3>Order summary</h3>
    <div class="line"><span>Subtotal</span><span><?= money($cart['subtotal']) ?></span></div>
    <div class="line"><span>Delivery</span><span><?= $cart['shipping'] ? money($cart['shipping']) : 'Free' ?></span></div>
    <div class="line total"><span>Total</span><span><?= money($cart['total']) ?></span></div>
    <a class="btn gold block" href="<?= url('checkout.php') ?>">Checkout</a>
  </aside>
</div>
<?php endif; ?>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
