HNOOR JEWELLERY - PHP + MySQLi store with admin panel
=====================================================
SETUP (new install)
1. Copy the folder to C:\xampp\htdocs\hnoor (or your hosting). Start Apache + MySQL.
2. Edit config.php if your MySQL user/password differ from XAMPP defaults.
3. Open /install.php -> create your admin account (password: 10+ characters, letters and numbers).
4. DELETE install.php afterwards.  Admin login: /admin/login.php

UPGRADING an existing install: copy these files over the old ones (keep your uploads/ folder and config.php).
The database upgrades itself automatically on the first page load (existing orders get encrypted, new tables are created).

ADMIN > APPEARANCE
- Logo & Branding : upload/replace/delete logo, mobile logo, sizes, live preview on 4 backgrounds.
- Homepage banners: image, text, button, position, zoom, fit mode, height, order, on/off + live preview (desktop/tablet/mobile).
- Announcements   : the floating moving bar at the very top; speed, pause on hover, order, links, on/off.
- Social media    : Facebook, Instagram, TikTok, YouTube, WhatsApp, Pinterest, X, Telegram or any website.

SECURITY & PRIVACY
- Customer name, phone, email, address, notes and transaction IDs are encrypted (AES-256-GCM) in the database.
  The key lives in includes/secret.key.php (auto-created). BACK IT UP: without it encrypted data cannot be read.
- Payment screenshots are private (only logged-in admins can open them); EXIF/GPS data is removed from every upload.
- Order tracking uses POST, so phone numbers never appear in URLs or logs. Visitor IPs are stored only as keyed hashes.
- Prepared statements everywhere, CSRF tokens, Argon2id/bcrypt passwords, login lockout (5 tries / 15 min),
  30-minute idle admin timeout, security headers + strict Content-Security-Policy, no third-party fonts or trackers.
- Admin > Security log records logins and important changes. "Erase customer data" wipes a customer's personal data on request.

CUSTOMER ACCOUNTS / ORDER HISTORY (added)
- Customers can create an account (phone + password) at register.php and log in at login.php.
- "My orders" (my-orders.php) lists every order with its tracking ID (order number), status steps, items, total and payment.
- Orders placed while logged in are saved automatically. After a guest order, the thank-you page offers to create an account
  and saves that order. Older guest orders can be added with order number + phone.
- Guest checkout and the public Track page still work exactly as before.
- Names, phones and emails are stored encrypted; passwords are hashed; login/register are rate limited.
- Database upgrades itself on first page load (new table "customers" + column orders.customer_id). Nothing is deleted.

FOOTER REDESIGN
- Footer now uses the Bootstrap 5.3.2 grid (only grid + spacing/flex utilities, self-hosted in assets/vendor/bootstrap-grid.min.css - MIT licence).
- Footer logo has a transparent background (no cream badge). Upload a light "Footer logo" in Admin > Logo & Branding to customise it.

CATEGORIES IN NAVBAR
- Admin > Categories: tick "Show this category in the top navbar" per category. Unticked categories stay on the Shop page, homepage and footer.
- Existing categories keep showing in the navbar until you untick them. The column is added automatically on first page load.

MOBILE (updated)
- Search icon in the mobile header opens a full-width search bar. Banner shows text on the left and picture beside it, like desktop.
- Categories on the home page are one swipeable row; shop filters are a swipeable row too.

CUSTOMER MESSAGES (new)
- Admin > Customer messages: add your own WhatsApp number and email, edit the ready-made message templates.
- Admin > Orders > open an order > "Message the customer": pick a message, edit it, then press "Send on WhatsApp" or "Send email".
