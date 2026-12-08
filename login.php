<?php
require_once __DIR__ . '/includes/functions.php';
if (customer_current()) redirect('my-orders.php');
$err = ''; $ph = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ph = trim($_POST['phone'] ?? ''); $pw = (string)($_POST['password'] ?? '');
    if (!empty($_POST['website'])) exit; // bot trap
    if (rl_count('login', 15) >= 8) $err = 'Too many attempts. Please wait 15 minutes and try again.';
    else {
        rl_hit('login');
        $c = valid_phone($ph) ? row('SELECT * FROM customers WHERE phone_hash=?', 's', [phone_hash($ph)]) : null;
        // always verify a hash so a wrong phone and a wrong password take the same time
        $ok = password_verify($pw, $c ? $c['password'] : hash_pw('not-a-real-password-1'));
        if ($c && $ok) {
            if (password_needs_rehash($c['password'], defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT)) run('UPDATE customers SET password=? WHERE id=?', 'si', [hash_pw($pw), $c['id']]);
            customer_login($c['id']);
            claim_last_order($c['id'], $c['phone_hash']);
            $next = ($_POST['next'] ?? '') === 'checkout' ? 'checkout.php' : 'my-orders.php';
            redirect($next);
        }
        $err = 'Phone number or password is incorrect.';
    }
}
$next = ($_GET['next'] ?? $_POST['next'] ?? '') === 'checkout' ? 'checkout' : '';
$title = 'Log in';
require __DIR__ . '/includes/header.php';
?>
<section class="page-head"><div class="wrap"><h1>Log in</h1></div></section>
<section class="section tight"><div class="wrap narrow">
  <p class="muted">Log in to see all your orders and their tracking IDs in one place.</p>
  <?php if ($err): ?><div class="alert"><?= e($err) ?></div><?php endif; ?>
  <form method="post" class="auth-form" novalidate><?= csrf_field() ?><div class="hp" aria-hidden="true"><input name="website" tabindex="-1" autocomplete="off"></div><input type="hidden" name="next" value="<?= e($next) ?>">
    <label>Phone number<input name="phone" value="<?= e($ph) ?>" required inputmode="tel" autocomplete="tel" placeholder="03xx xxxxxxx"></label>
    <label>Password<input type="password" name="password" required autocomplete="current-password"></label>
    <button class="btn gold block">Log in</button>
  </form>
  <p class="center muted small">New here? <a href="<?= url('register.php' . ($next ? '?next=checkout' : '')) ?>"><b>Create an account</b></a> &middot; <a href="<?= url('track.php') ?>">Track an order without an account</a></p>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
