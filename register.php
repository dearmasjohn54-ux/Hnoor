<?php
require_once __DIR__ . '/includes/functions.php';
if (customer_current()) redirect('my-orders.php');
$err = []; $f = ['name' => '', 'phone' => '', 'email' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($f as $k => $_) $f[$k] = trim($_POST[$k] ?? '');
    $pw = (string)($_POST['password'] ?? ''); $pw2 = (string)($_POST['password2'] ?? '');
    if (!empty($_POST['website'])) exit; // bot trap
    if (rl_count('register', 60) >= 6) $err['general'] = 'Too many attempts. Please try again later.';
    else {
        rl_hit('register');
        if (mb_strlen($f['name']) < 2 || mb_strlen($f['name']) > 100) $err['name'] = 'Enter your full name.';
        if (!valid_phone($f['phone'])) $err['phone'] = 'Enter a valid phone number.';
        if ($f['email'] !== '' && !filter_var($f['email'], FILTER_VALIDATE_EMAIL)) $err['email'] = 'Enter a valid email or leave it empty.';
        if (!cust_pw_ok($pw)) $err['password'] = 'Use at least 8 characters with a letter and a number.';
        elseif ($pw !== $pw2) $err['password2'] = 'The two passwords do not match.';
        if (!$err) {
            $hash = phone_hash($f['phone']);
            if (val('SELECT id FROM customers WHERE phone_hash=?', 's', [$hash])) $err['phone'] = 'An account with this phone number already exists. Please log in instead.';
            else {
                try {
                    run('INSERT INTO customers (name,phone,phone_hash,email,password) VALUES (?,?,?,?,?)', 'sssss', [enc($f['name']), enc($f['phone']), $hash, $f['email'] !== '' ? enc($f['email']) : null, hash_pw($pw)]);
                    $cid = last_id(); customer_login($cid); claim_last_order($cid, $hash);
                    flash('Welcome! Your account is ready. Your orders will appear here.');
                    redirect(($_POST['next'] ?? '') === 'checkout' ? 'checkout.php' : 'my-orders.php');
                } catch (mysqli_sql_exception $ex) { $err['phone'] = 'An account with this phone number already exists. Please log in instead.'; }
            }
        }
    }
}
$next = ($_GET['next'] ?? $_POST['next'] ?? '') === 'checkout' ? 'checkout' : '';
$title = 'Create account';
require __DIR__ . '/includes/header.php';
function fe($err, $k) { return isset($err[$k]) ? '<span class="field-err">' . e($err[$k]) . '</span>' : ''; }
?>
<section class="page-head"><div class="wrap"><h1>Create account</h1></div></section>
<section class="section tight"><div class="wrap narrow">
  <p class="muted">Save your orders and see every tracking ID any time. You can still order without an account.</p>
  <?php if (!empty($err['general'])): ?><div class="alert"><?= e($err['general']) ?></div><?php endif; ?>
  <form method="post" class="auth-form" novalidate><?= csrf_field() ?><div class="hp" aria-hidden="true"><input name="website" tabindex="-1" autocomplete="off"></div><input type="hidden" name="next" value="<?= e($next) ?>">
    <label>Full name<input name="name" value="<?= e($f['name']) ?>" required autocomplete="name"><?= fe($err, 'name') ?></label>
    <label>Phone number<input name="phone" value="<?= e($f['phone']) ?>" required inputmode="tel" autocomplete="tel" placeholder="03xx xxxxxxx"><?= fe($err, 'phone') ?></label>
    <label>Email (optional)<input type="email" name="email" value="<?= e($f['email']) ?>" autocomplete="email"><?= fe($err, 'email') ?></label>
    <label>Password<input type="password" name="password" required autocomplete="new-password"><?= fe($err, 'password') ?></label>
    <label>Confirm password<input type="password" name="password2" required autocomplete="new-password"><?= fe($err, 'password2') ?></label>
    <button class="btn gold block">Create account</button>
    <p class="privacy-note">Your name, phone and email are stored encrypted. Use the same phone number you give at checkout.</p>
  </form>
  <p class="center muted small">Already have an account? <a href="<?= url('login.php' . ($next ? '?next=checkout' : '')) ?>"><b>Log in</b></a></p>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
