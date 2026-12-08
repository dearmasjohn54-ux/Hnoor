<?php
require_once __DIR__ . '/includes/functions.php';
$no = $_SESSION['last_order'] ?? '';
$o = $no ? row('SELECT * FROM orders WHERE order_no=?', 's', [$no]) : null;
if (!$o) redirect('shop.php');
$o = order_dec($o);
$title = 'Order placed';
require __DIR__ . '/includes/header.php';
?>
<section class="section"><div class="wrap narrow center success">
  <div class="tick" aria-hidden="true"></div>
  <h1>Thank you, <?= e(explode(' ', $o['name'])[0]) ?>!</h1>
  <p>Your order <b><?= e($o['order_no']) ?></b> has been placed.</p>
  <p class="muted"><?= $o['payment_status'] === 'awaiting_verification' ? 'We will verify your payment and confirm your order shortly.' : 'Please keep ' . strip_tags(money($o['total'])) . ' ready for delivery.' ?></p>
  <form method="post" action="<?= url('track.php') ?>" class="inline-form"><?= csrf_field() ?><input type="hidden" name="no" value="<?= e($o['order_no']) ?>"><input type="hidden" name="phone" value="<?= e($o['phone']) ?>"><button class="btn gold">Track this order</button> <a class="btn outline" href="<?= url('shop.php') ?>">Continue shopping</a></form>
  <p class="muted small">Your tracking ID: <b><?= e($o['order_no']) ?></b> <button type="button" class="link" data-copy="<?= e($o['order_no']) ?>">Copy</button></p>
  <?php $cu = customer_current(); if ($cu): ?>
    <p class="muted small">This order is saved in <a href="<?= url('my-orders.php') ?>"><b>My orders</b></a>, so you can see its tracking ID any time.</p>
  <?php else: ?>
    <div class="track-card save-order"><h3>Keep your order history</h3>
      <p class="muted small">Create a password to see this order and its tracking ID any time, plus all your future orders. Already have an account? <a href="<?= url('login.php') ?>"><b>Log in</b></a> to add this order.</p>
      <form method="post" action="<?= url('register.php') ?>" class="auth-form"><?= csrf_field() ?><div class="hp" aria-hidden="true"><input name="website" tabindex="-1" autocomplete="off"></div>
        <input type="hidden" name="name" value="<?= e($o['name']) ?>"><input type="hidden" name="phone" value="<?= e($o['phone']) ?>"><input type="hidden" name="email" value="<?= e($o['email']) ?>">
        <label>Password<input type="password" name="password" required autocomplete="new-password" placeholder="8+ characters, letter and number"></label>
        <label>Confirm password<input type="password" name="password2" required autocomplete="new-password"></label>
        <button class="btn gold block">Create account &amp; save my orders</button>
      </form></div>
  <?php endif; ?>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
