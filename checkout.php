<?php
require_once __DIR__ . '/includes/functions.php';
$cart = cart_data();
if (!$cart['items']) redirect('cart.php');
$methods = rows('SELECT * FROM payment_methods WHERE active=1 ORDER BY sort_order, id');
$err = []; $f = ['name' => '', 'phone' => '', 'email' => '', 'city' => '', 'address' => '', 'notes' => '', 'pm' => '', 'trx' => ''];
$cu = customer_current();
if ($cu && $_SERVER['REQUEST_METHOD'] !== 'POST') { // logged-in customers get their details filled in
    $f['name'] = $cu['name']; $f['phone'] = $cu['phone']; $f['email'] = (string)$cu['email'];
    $last = row('SELECT city, address FROM orders WHERE customer_id=? ORDER BY id DESC LIMIT 1', 'i', [(int)$cu['id']]);
    if ($last) { $f['city'] = dec($last['city']); $f['address'] = dec($last['address']); }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($f as $k => $_) $f[$k] = trim($_POST[$k] ?? '');
    if (!empty($_POST['website'])) exit; // bot trap
    if (rl_count('checkout', 60) >= 15) $err['general'] = 'Too many attempts. Please wait a while and try again.'; else rl_hit('checkout');
    $pm = null; foreach ($methods as $m) if ($m['id'] == $f['pm']) $pm = $m;
    if (mb_strlen($f['name']) < 2) $err['name'] = 'Enter your full name.';
    if (!preg_match('/^[0-9+\-\s]{10,15}$/', $f['phone'])) $err['phone'] = 'Enter a valid phone number.';
    if ($f['email'] !== '' && !filter_var($f['email'], FILTER_VALIDATE_EMAIL)) $err['email'] = 'Enter a valid email or leave it empty.';
    if ($f['city'] === '') $err['city'] = 'Enter your city.';
    if (mb_strlen($f['address']) < 8) $err['address'] = 'Enter your complete delivery address.';
    if (!$pm) $err['pm'] = 'Choose a payment method.';
    $proof = null;
    if ($pm && $pm['requires_proof']) {
        if (mb_strlen($f['trx']) < 4) $err['trx'] = 'Enter the transaction ID / reference number.';
        try { $proof = upload_image($_FILES['proof'] ?? null, 'proofs'); } catch (Exception $ex) { $err['proof'] = $ex->getMessage(); }
        if (!$proof && !isset($err['proof'])) $err['proof'] = 'Upload a screenshot of your payment.';
    }
    if ($err && $proof) { delete_upload($proof); $proof = null; }
    if (!$err) {
        global $db;
        try {
            $db->begin_transaction();
            foreach ($cart['items'] as $i) {
                if (!run('UPDATE products SET stock=stock-? WHERE id=? AND stock>=?', 'iii', [$i['qty'], $i['id'], $i['qty']])) throw new Exception($i['name'] . ' just went out of stock. Please update your cart.');
            }
            do { $no = 'HN' . date('ymd') . random_int(1000, 9999); } while (val('SELECT id FROM orders WHERE order_no=?', 's', [$no]));
            $pstat = $pm['requires_proof'] ? 'awaiting_verification' : 'cod_pending';
            $trx = $pm['requires_proof'] ? $f['trx'] : null; $email = $f['email'] ?: null; $notes = $f['notes'] ?: null;
            run('INSERT INTO orders (order_no,name,phone,phone_hash,email,city,address,notes,subtotal,shipping,total,payment_method_id,payment_method_name,payment_status,trx_id,proof_image,customer_id) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                'ssssssssdddissssi', [$no, enc($f['name']), enc($f['phone']), phone_hash($f['phone']), $email ? enc($email) : null, enc($f['city']), enc($f['address']), $notes ? enc($notes) : null, $cart['subtotal'], $cart['shipping'], $cart['total'], $pm['id'], $pm['name'], $pstat, $trx ? enc($trx) : null, $proof, $cu ? (int)$cu['id'] : null]);
            $oid = last_id();
            foreach ($cart['items'] as $i) run('INSERT INTO order_items (order_id,product_id,name,price,qty,image) VALUES (?,?,?,?,?,?)', 'iisdis', [$oid, $i['id'], $i['name'], $i['unit'], $i['qty'], $i['image']]);
            $db->commit();
            unset($_SESSION['cart']); $_SESSION['last_order'] = $no;
            redirect('order-success.php');
        } catch (Throwable $ex) {
            $db->rollback();
            if ($proof) delete_upload($proof);
            $err['general'] = $ex instanceof Exception ? $ex->getMessage() : (DEBUG ? $ex->getMessage() : 'Could not place your order. Please try again.');
        }
    }
}
$title = 'Checkout';
require __DIR__ . '/includes/header.php';
function fe($err, $k) { return isset($err[$k]) ? '<span class="field-err">' . e($err[$k]) . '</span>' : ''; }
?>
<section class="page-head"><div class="wrap"><h1>Checkout</h1></div></section>
<section class="section tight"><div class="wrap">
<?php if (!empty($err['general'])): ?><div class="alert"><?= e($err['general']) ?></div><?php endif; ?>
<form method="post" enctype="multipart/form-data" class="cart-layout" novalidate autocomplete="on">
  <?= csrf_field() ?><div class="hp" aria-hidden="true"><input name="website" tabindex="-1" autocomplete="off"></div>
  <div>
    <h3>Delivery details</h3>
    <?php if (!$cu): ?><p class="muted small">Want to see your order history and tracking IDs later? <a href="<?= url('login.php?next=checkout') ?>"><b>Log in</b></a> or <a href="<?= url('register.php?next=checkout') ?>"><b>create an account</b></a>. Guest checkout works too.</p><?php endif; ?>
    <div class="form-grid">
      <label>Full name<input name="name" value="<?= e($f['name']) ?>" required><?= fe($err, 'name') ?></label>
      <label>Phone number<input name="phone" value="<?= e($f['phone']) ?>" required placeholder="03xx xxxxxxx"><?= fe($err, 'phone') ?></label>
      <label>Email (optional)<input type="email" name="email" value="<?= e($f['email']) ?>"><?= fe($err, 'email') ?></label>
      <label>City<input name="city" value="<?= e($f['city']) ?>" required><?= fe($err, 'city') ?></label>
      <label class="full">Complete address<textarea name="address" rows="3" required><?= e($f['address']) ?></textarea><?= fe($err, 'address') ?></label>
      <label class="full">Order notes (optional)<textarea name="notes" rows="2"><?= e($f['notes']) ?></textarea></label>
    </div>
    <h3>Payment method</h3><?= fe($err, 'pm') ?>
    <?php if (!$methods): ?><div class="alert">No payment method is available right now. Please contact us.</div><?php endif; ?>
    <div class="pm-list">
    <?php foreach ($methods as $m): ?>
      <label class="pm"><input type="radio" name="pm" value="<?= (int)$m['id'] ?>" data-proof="<?= (int)$m['requires_proof'] ?>" <?= $f['pm'] == $m['id'] ? 'checked' : '' ?>>
        <span><b><?= e($m['name']) ?></b><small><?= $m['type'] === 'cod' ? 'Pay when you receive' : 'Pay now, we verify it' ?></small></span></label>
      <div class="pm-detail" data-for="<?= (int)$m['id'] ?>" hidden>
        <?php if ($m['instructions']): ?><p><?= nl2br(e($m['instructions'])) ?></p><?php endif; ?>
        <?php if ($m['account_number']): ?><div class="acct"><span>Account title</span><b><?= e($m['account_title']) ?></b><span><?= $m['type'] === 'bank' ? 'Account / IBAN' : 'Account number' ?></span><b><?= e($m['account_number']) ?></b></div><?php endif; ?>
      </div>
    <?php endforeach; ?>
    </div>
    <div class="proof" hidden>
      <div class="form-grid">
        <label>Transaction ID / reference<input name="trx" value="<?= e($f['trx']) ?>"><?= fe($err, 'trx') ?></label>
        <label>Payment screenshot<input type="file" name="proof" accept="image/jpeg,image/png,image/webp"><?= fe($err, 'proof') ?></label>
      </div>
      <p class="muted small">Your order is confirmed after we verify the payment.</p>
    </div>
  </div>
  <aside class="summary"><h3>Your order</h3>
    <?php foreach ($cart['items'] as $i): ?><div class="line"><span><?= e($i['name']) ?> x <?= (int)$i['qty'] ?></span><span><?= money($i['line']) ?></span></div><?php endforeach; ?>
    <div class="line"><span>Subtotal</span><span><?= money($cart['subtotal']) ?></span></div>
    <div class="line"><span>Delivery</span><span><?= $cart['shipping'] ? money($cart['shipping']) : 'Free' ?></span></div>
    <div class="line total"><span>Total</span><span><?= money($cart['total']) ?></span></div>
    <button class="btn gold block">Place order</button>
    <p class="privacy-note">Your name, phone and address are encrypted and used only to deliver your order. We never share them.</p>
  </aside>
</form>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
