<?php
require_once __DIR__ . '/includes/functions.php';
// Tracking uses POST so the phone number never appears in URLs, browser history or server logs
$no = trim($_POST['no'] ?? ''); $ph = trim($_POST['phone'] ?? ''); $o = null; $items = []; $limited = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $no !== '' && $ph !== '') {
    if (rl_count('track', 15) >= 8) $limited = true;
    else {
        rl_hit('track');
        $o = row('SELECT * FROM orders WHERE order_no=? AND phone_hash=?', 'ss', [$no, phone_hash($ph)]);
        if ($o) $items = rows('SELECT * FROM order_items WHERE order_id=?', 'i', [$o['id']]);
    }
}
$title = 'Track your order';
require __DIR__ . '/includes/header.php';
$steps = ['pending' => 'Placed', 'confirmed' => 'Confirmed', 'processing' => 'Preparing', 'shipped' => 'Shipped', 'delivered' => 'Delivered'];
$pay = ['cod_pending' => 'Pay on delivery', 'awaiting_verification' => 'Payment under review', 'verified' => 'Payment verified', 'rejected' => 'Payment rejected - contact us', 'refunded' => 'Refunded'];
?>
<section class="page-head"><div class="wrap"><h1>Track your order</h1></div></section>
<section class="section tight"><div class="wrap narrow">
  <form class="form-grid" method="post"><?= csrf_field() ?><label>Order number<input name="no" value="<?= e($no) ?>" placeholder="HN2401011234" required></label><label>Phone used at checkout<input name="phone" value="<?= e($ph) ?>" required autocomplete="off"></label><div class="full"><button class="btn gold">Track order</button></div></form>
  <?php if ($limited): ?><div class="alert">Too many attempts. Please wait a few minutes and try again.</div><?php elseif ($no !== '' && $ph !== '' && !$o): ?><div class="alert">No order found. Check the order number and phone number.</div><?php endif; ?>
  <?php if ($o): ?>
    <div class="track-card">
      <h3>Order <?= e($o['order_no']) ?></h3>
      <?php if ($o['order_status'] === 'cancelled'): ?><p class="alert">This order was cancelled.</p><?php else: $reached = true; ?>
      <ol class="steps"><?php foreach ($steps as $k => $l): ?><li class="<?= $reached ? 'done' : '' ?>"><?= e($l) ?></li><?php if ($k === $o['order_status']) $reached = false; endforeach; ?></ol><?php endif; ?>
      <p><b>Payment:</b> <?= e($o['payment_method_name']) ?> - <?= e($pay[$o['payment_status']] ?? '') ?></p>
      <?php foreach ($items as $i): ?><div class="line"><span><?= e($i['name']) ?> x <?= (int)$i['qty'] ?></span><span><?= money($i['price'] * $i['qty']) ?></span></div><?php endforeach; ?>
      <div class="line total"><span>Total</span><span><?= money($o['total']) ?></span></div>
    </div>
  <?php endif; ?>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
