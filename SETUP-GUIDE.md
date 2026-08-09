# Fursketch — setup guide

Everything you need to get the site live on normal cPanel hosting.
No Composer, no Node, no build step — upload the files and it runs.

**What it needs:** PHP 8.0 or newer, MySQL/MariaDB, and the `curl`, `gd` and `pdo_mysql`
extensions (all standard on cPanel hosts).

---

## 1. Upload the files

1. In cPanel open **File Manager**.
2. Go to `public_html`.
   - If Fursketch is the *whole* site, upload into `public_html` itself.
   - If it lives at `yourdomain.com/shop`, make a `shop` folder and upload into that.
3. Upload `fursketch.zip`, then right-click it → **Extract**.
4. Delete the zip afterwards.

> Prefer FTP? FileZilla works the same way — drag the contents of the `fursketch` folder
> into `public_html`.

---

## 2. Create the database

1. cPanel → **MySQL® Databases**.
2. **Create New Database** → name it `fursketch`.
   cPanel prefixes it, so the real name is something like `myuser_fursketch`. Write it down.
3. Under **MySQL Users** create a user, e.g. `fsuser`, with a strong password.
   The real name will be `myuser_fsuser`. Write that down too.
4. Under **Add User To Database**, add the user to the database and tick **ALL PRIVILEGES**.

Don't import anything in phpMyAdmin — the installer does that for you in the next step.

---

## 3. Run the installer

Open **`https://yourdomain.com/install.php`** in your browser.

It checks your server, then asks for one screen of details:

- the database name, user and password from step 2
- your shop name, web address and currency
- the email and password you want to sign in with
- PayPal keys (optional — you can add these later)

Press **Install Fursketch** and it will create all 10 tables, add the demo illustrations,
create your admin account and write `config/config.php` for you.

**Then delete `install.php`** in File Manager. The installer locks itself once `config.php`
exists, but it should not stay on a live site.

> **Subfolder install?** The web address field must include it, e.g. `https://yourdomain.com/shop`.

> Prefer to do it by hand? Import `sql/fursketch.sql` in phpMyAdmin, copy
> `config/config.sample.php` to `config/config.php` and fill in the values yourself. The default
> login is then `admin@fursketch.com` / `fursketch123` — change it immediately.

---

## 4. Fix folder permissions

If the installer flagged anything as not writable, right-click each of these in File Manager
→ **Change Permissions** → `755`:

- `config`
- `uploads`
- `uploads/previews`
- `uploads/commissions`
- `downloads`

If uploads still fail, try `775`.

---

## 5. Sign in

Go to `https://yourdomain.com/admin/` and use the email and password you chose in the installer.

---

## 6. Connect PayPal

1. Sign in at <https://developer.paypal.com> with your PayPal account.
2. **Apps & Credentials** → make sure you are on the **Sandbox** tab for testing.
3. **Create App** → name it "Fursketch" → copy the **Client ID** and **Secret**.
4. Put them in `config/config.php`:

```php
define('PAYPAL_MODE',          'sandbox');
define('PAYPAL_CLIENT_ID',     'AZx...your client id...');
define('PAYPAL_CLIENT_SECRET', 'EHy...your secret...');
```

5. Test a purchase using a sandbox buyer account (Testing Tools → Sandbox Accounts).
6. When you are happy, switch to the **Live** tab, create a live app, and update:

```php
define('PAYPAL_MODE', 'live');
```
plus the live client ID and secret.

**Money goes straight to the PayPal account that owns the app.** There is nothing else to set up.

---

## 8. Go live properly

In `config/config.php`:

```php
define('DEBUG', false);
```

Then in cPanel → **SSL/TLS Status**, run AutoSSL so the site is on `https://`.
Once the padlock works, open `.htaccess` and uncomment these two lines:

```apache
RewriteCond %{HTTPS} off
RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
```

Finally, edit `robots.txt` and replace `YOURDOMAIN.com`.

The admin **Dashboard** has a "Before you go live" checklist that verifies all of this for you.

---

## Day-to-day: adding an illustration

Admin → **Illustrations** → **+ Add illustration**

| Field | What to put |
|---|---|
| Title | "Sitting Whippet" |
| Description | A sentence or two — this is your sales copy |
| Price | e.g. `14.00` |
| Sale price | Leave empty unless it is discounted |
| Preview image | A **web-sized** JPG/PNG (approx 1200px). Tick the watermark box |
| Artwork file | The **real** high-res file the buyer downloads — a ZIP is best |
| Collection | Which group it belongs to |
| Live in the shop | Tick when ready |

The preview goes in a public folder. The artwork file goes in `/downloads`, which is
blocked from the web — the only way to get it is a paid, time-limited download link.

---

## Day-to-day: a custom commission

1. Customer fills in **Custom portrait** on the site and uploads photos.
2. You get an email; the request appears in Admin → **Commissions** as *Awaiting quote*.
3. Open it, look at the photos, enter an amount and a message, hit **Send quote**.
   The customer gets an email with a private link.
4. They approve and pay through PayPal on that link. Status becomes *Paid*.
5. You draw it. Upload the finished file on the same commission page.
6. The customer is emailed a download link automatically. Status becomes *Delivered*.

---

## Things that sometimes go wrong

**"Database connection failed"**
The database name or user in `config.php` does not match cPanel. Remember the `youruser_` prefix,
and check the user was actually added to the database with all privileges.

**The page loads but has no styling — plain text and blue links, broken images**
The CSS and images are 404ing. Since version 1.1 the site works out its own address from the
request, so this should not happen — make sure `includes/functions.php` is the current version,
and check the `assets` folder actually uploaded (File Manager → you should see
`assets/css/style.css`). If you want to pin the address by hand instead, set `SITE_URL` in
`config/config.php` to the exact address in your browser bar — no trailing slash, matching
`http`/`https`, and including the subfolder if the shop is in one.

**Site shows a blank white page**
Set `DEBUG` to `true` in `config.php` to see the real error, fix it, then set it back to `false`.

**Emails never arrive**
Some hosts disable PHP's `mail()`. Create a real mailbox in cPanel → **Email Accounts**, then use an
SMTP library. The only function you need to change is `send_mail()` in `includes/functions.php` —
everything else calls through it.

**Uploads fail on big files**
cPanel → **MultiPHP INI Editor** → raise `upload_max_filesize` and `post_max_size` to e.g. `64M`.

**Images do not appear after upload**
Permissions on `uploads` — see step 5.

**"500 Internal Server Error" right after upload**
Usually `.htaccess`. Rename it to `.htaccess-off` to confirm; if that fixes it, your host does not
support one of the directives — remove the `mod_expires`/`mod_deflate` blocks.

---

## What is where

```
index.php            homepage
shop.php             gallery with filters, search, sorting
product.php          single illustration
cart.php             cart
checkout.php         PayPal Smart Buttons checkout
order-complete.php   receipt + download links
download.php         the ONLY way a paid file is served
custom.php           commission request form
commission.php       customer's private quote/pay/download page
contact.php          contact form
licence.php          licence and terms
404.php              not found

admin/               the whole studio back office
api/                 server-side PayPal create + capture
config/config.php    YOUR settings (never share this file)
includes/            shared code: db, helpers, cart, orders, paypal
uploads/             public preview images + customer reference photos
downloads/           private artwork files — blocked from the web
sql/fursketch.sql    the database, for phpMyAdmin
tools/selftest.php   optional: `php tools/selftest.php` checks the order flow
```

---

## A word on security

- Prices are always re-read from the database at checkout — a customer cannot edit them.
- The payment is only trusted after PayPal's server confirms `COMPLETED`, and the captured
  amount is compared against the order total.
- Artwork files live outside the public folder and are served only through tokenised,
  expiring, count-limited links.
- Every form is CSRF-protected; every query uses prepared statements.
- Admin passwords are stored as bcrypt hashes, with lockout after five failed attempts.

Keep `config/config.php` private, keep `DEBUG` off in production, and take a phpMyAdmin
**Export** of the database now and then as a backup.
