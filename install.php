<?php
// One-time installer. Delete this file after installation.
require_once __DIR__ . '/config.php';
if (file_exists(__DIR__ . '/install.lock')) exit('Already installed. Please delete install.php from your server.');
session_start();
if (empty($_SESSION['ic'])) $_SESSION['ic'] = bin2hex(random_bytes(16));
$err = ''; $done = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!hash_equals($_SESSION['ic'], $_POST['ic'] ?? '')) throw new Exception('Session expired, refresh the page.');
        $name = trim($_POST['name'] ?? ''); $email = trim($_POST['email'] ?? ''); $pass = $_POST['password'] ?? '';
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new Exception('Enter a valid name and email.');
        if (strlen($pass) < 10 || !preg_match('/[A-Za-z]/', $pass) || !preg_match('/\d/', $pass)) throw new Exception('Password must be at least 10 characters and include letters and numbers.');
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $m = new mysqli(DB_HOST, DB_USER, DB_PASS);
        $m->set_charset('utf8mb4');
        $m->query('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        $m->select_db(DB_NAME);
        foreach (array_filter(array_map('trim', explode(';', file_get_contents(__DIR__ . '/includes/database.sql')))) as $sql) $m->query($sql);

        $st = $m->prepare('INSERT INTO admins (name,email,password) VALUES (?,?,?)');
        $hash = password_hash($pass, defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT); $st->bind_param('sss', $name, $email, $hash); $st->execute();

        $defaults = ['store_name' => 'HNOOR', 'tagline' => 'Handcrafted jewellery for everyday elegance', 'phone' => '', 'email' => $email,
            'address' => '', 'currency' => 'Rs.', 'shipping_fee' => '250', 'free_shipping_over' => '5000', 'ticker_speed' => '5', 'ticker_pause' => '1', 'social_float' => '1', 'schema_v' => '6'];
        $st = $m->prepare('INSERT IGNORE INTO settings (skey,svalue) VALUES (?,?)');
        foreach ($defaults as $k => $v) { $st->bind_param('ss', $k, $v); $st->execute(); }

        $pm = [['cod', 'Cash on Delivery', '', '', 'Pay in cash when your order arrives.', 0, 1, 1],
               ['wallet', 'JazzCash', '', '', 'Send the total amount to the account below, then enter your Transaction ID and upload a screenshot.', 1, 0, 2],
               ['wallet', 'Easypaisa', '', '', 'Send the total amount to the account below, then enter your Transaction ID and upload a screenshot.', 1, 0, 3],
               ['bank', 'Bank Transfer', '', '', 'Transfer the total amount to the bank account below, then enter your reference number and upload the receipt.', 1, 0, 4]];
        $st = $m->prepare('INSERT INTO payment_methods (type,name,account_title,account_number,instructions,requires_proof,active,sort_order) VALUES (?,?,?,?,?,?,?,?)');
        foreach ($pm as $p) { $st->bind_param('sssssiii', ...$p); $st->execute(); }
        $st = $m->prepare('INSERT INTO announcements (text,sort_order,active) VALUES (?,?,?)');
        foreach ([['Free delivery on orders above Rs. 5,000', 1, 1], ['Cash on delivery available', 2, 1], ['Discover our latest jewellery collection.', 3, 0], ['New arrivals are now available!', 4, 0]] as $a) { $st->bind_param('sii', ...$a); $st->execute(); }
        file_put_contents(__DIR__ . '/install.lock', date('c'));
        $done = true;
    } catch (Throwable $ex) { $err = DEBUG ? $ex->getMessage() : ($ex instanceof mysqli_sql_exception ? 'Database error. Check DB settings in config.php.' : $ex->getMessage()); }
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Install HNOOR</title>
<style>body{font-family:system-ui,sans-serif;background:#10302a;display:grid;place-items:center;min-height:100vh;margin:0}form,.box{background:#fff;padding:32px;border-radius:10px;width:min(420px,92vw)}h1{margin:0 0 6px;font-size:22px}p{color:#666;margin:0 0 18px}label{display:block;font-size:13px;margin:12px 0 4px}input{width:100%;padding:11px;border:1px solid #ccc;border-radius:6px;box-sizing:border-box}button{margin-top:18px;width:100%;padding:12px;background:#b08d57;color:#fff;border:0;border-radius:6px;font-size:15px;cursor:pointer}.err{background:#fde8e8;color:#9b1c1c;padding:10px;border-radius:6px;margin-bottom:10px}a{color:#10302a}</style></head><body>
<?php if ($done): ?><div class="box"><h1>Installed successfully</h1><p>Your store and admin account are ready. Delete <b>install.php</b> from the server now.</p><a href="admin/login.php">Go to admin login</a></div>
<?php else: ?><form method="post"><h1>HNOOR store setup</h1><p>Creates the database tables and your admin account. DB details come from config.php.</p>
<?php if ($err): ?><div class="err"><?= htmlspecialchars($err) ?></div><?php endif; ?>
<input type="hidden" name="ic" value="<?= $_SESSION['ic'] ?>">
<label>Your name</label><input name="name" required><label>Admin email</label><input type="email" name="email" required><label>Admin password (min 10 characters, letters + numbers)</label><input type="password" name="password" required minlength="10">
<button>Install</button></form><?php endif; ?></body></html>
