<?php
require_once __DIR__ . '/includes/functions.php';
$cu = customer_current();
if (!$cu) redirect('login.php');
$cid = (int)$cu['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = $_POST['action'] ?? '';
    if ($a === 'logout') {
        unset($_SESSION['customer']); session_regenerate_id(true);
        flash('You have been logged out.'); redirect('login.php');
    }
    if ($a === 'add_order') { // save an older order (placed without logging in) to this account
        $no = strtoupper(trim($_POST['no'] ?? '')); $ph = trim($_POST['phone'] ?? '');
        if (rl_count('track', 15) >= 8) flash('Too many attempts. Please wait a few minutes and try again.', 'err');
        else {
            rl_hit('track');
            $o = ($no !== '' && valid_phone($ph)) ? row('SELECT id, customer_id FROM orders WHERE order_no=? AND phone_hash=?', 'ss', [$no, phone_hash($ph)]) : null;
            if (!$o || ($o['customer_id'] && (int)$o['customer_id'] !== $cid)) flash('No order found. Check the order number and phone number.', 'err');
            elseif ((int)$o['customer_id'] === $cid) flash('That order is already in your list.');
            else { run('UPDATE orders SET customer_id=? WHERE id=? AND customer_id IS NULL', 'ii', [$cid, $o['id']]); flash('Order ' . $no . ' was added to your account.'); }
        }
        redirect('my-orders.php');
    }
    if ($a === 'delete_account') {
        $row = row('SELECT password FROM customers WHERE id=?', 'i', [$cid]);
        if (rl_count('login', 15) >= 8) flash('Too many attempts. Please wait 15 minutes and try again.', 'err');
        elseif (!$row || !password_verify((string)($_POST['password'] ?? ''), $row['password'])) { rl_hit('login'); flash('Password is incorrect. Your account was not deleted.', 'err'); }
        else {
            run('UPDATE orders SET customer_id=NULL WHERE customer_id=?', 'i', [$cid]);
            run('DELETE FROM customers WHERE id=?', 'i', [$cid]);
            unset($_SESSION['customer']); session_regenerate_id(true);
            flash('Your account was deleted. Your past orders are still tracked with your order number and phone.'); redirect('login.php');
        }
        redirect('my-orders.php');
    }
    redirect('my-orders.php');
}

$orders = rows('SELECT id, order_no, total, payment_method_name, payment_status, order_status, created_at FROM orders WHERE customer_id=? ORDER BY id DESC LIMIT 100', 'i', [$cid]);
$items = [];
if ($orders) {
    $ids = array_map('intval', array_column($orders, 'id'));
    foreach (rows('SELECT order_id, name, price, qty FROM order_items WHERE order_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY id', str_repeat('i', count($ids)), $ids) as $it) $items[$it['order_id']][] = $it;
}
$steps = ['pending' => 'Placed', 'confirmed' => 'Confirmed', 'processing' => 'Preparing', 'shipped' => 'Shipped', 'delivered' => 'Delivered'];
$pay = ['cod_pending' => 'Pay on delivery', 'awaiting_verification' => 'Payment under review', 'verified' => 'Payment verified', 'rejected' => 'Payment rejected - contact us', 'refunded' => 'Refunded'];
$title = 'My orders';
require __DIR__ . '/includes/header.php';
?>
<section class="page-head"><div class="wrap narrow acct-head">
  <div><h1>My orders</h1><p class="muted">Hello, <?= e(explode(' ', $cu['name'])[0]) ?>. Your tracking ID is the order number shown on each order.</p></div>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="logout"><button class="btn outline small">Log out</button></form>
</div></section>
<section class="section tight"><div class="wrap narrow">
<?php if (!$orders): ?>
  <div class="track-card center"><h3>No orders yet</h3><p class="muted">When you place an order while logged in, it appears here with its tracking ID.</p><a class="btn gold" href="<?= url('shop.php') ?>">Start shopping</a></div>
<?php endif; ?>
<?php foreach ($orders as $o): $cancelled = $o['order_status'] === 'cancelled'; ?>
  <article class="track-card order-card">
    <div class="order-top">
      <div><span class="muted small">Tracking ID / Order number</span><br><b class="order-no"><?= e($o['order_no']) ?></b> <button type="button" class="link" data-copy="<?= e($o['order_no']) ?>">Copy</button></div>
      <span class="opill <?= $cancelled ? 'bad' : ($o['order_status'] === 'delivered' ? 'good' : '') ?>"><?= e($cancelled ? 'Cancelled' : ($steps[$o['order_status']] ?? ucfirst($o['order_status']))) ?></span>
    </div>
    <p class="muted small"><?= e(date('d M Y, h:i A', strtotime($o['created_at']))) ?></p>
    <?php if (!$cancelled): $reached = true; ?>
      <ol class="steps"><?php foreach ($steps as $k => $l): ?><li class="<?= $reached ? 'done' : '' ?>"><?= e($l) ?></li><?php if ($k === $o['order_status']) $reached = false; endforeach; ?></ol>
    <?php endif; ?>
    <?php foreach ($items[$o['id']] ?? [] as $i): ?><div class="line"><span><?= e($i['name']) ?> x <?= (int)$i['qty'] ?></span><span><?= money($i['price'] * $i['qty']) ?></span></div><?php endforeach; ?>
    <div class="line total"><span>Total</span><span><?= money($o['total']) ?></span></div>
    <p class="small"><b>Payment:</b> <?= e($o['payment_method_name']) ?> - <?= e($pay[$o['payment_status']] ?? '') ?></p>
  </article>
<?php endforeach; ?>

  <div class="track-card">
    <h3>Placed an order before without logging in?</h3>
    <p class="muted small">Add it to your account with its order number and the phone number used at checkout.</p>
    <form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="action" value="add_order">
      <label>Order number<input name="no" placeholder="HN2401011234" required></label>
      <label>Phone used at checkout<input name="phone" required inputmode="tel" autocomplete="off"></label>
      <div class="full"><button class="btn outline small">Add order</button></div>
    </form>
  </div>

  <details class="track-card danger-zone"><summary>Delete my account</summary>
    <p class="muted small">This removes your login and personal details from your account. Your past orders stay in our records and can still be tracked with the order number and phone.</p>
    <form method="post" class="auth-form" data-confirm="Delete your account? This cannot be undone."><?= csrf_field() ?><input type="hidden" name="action" value="delete_account">
      <label>Confirm with your password<input type="password" name="password" required autocomplete="current-password"></label>
      <button class="btn small" style="background:var(--danger);border-color:var(--danger)">Delete my account</button>
    </form>
  </details>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
