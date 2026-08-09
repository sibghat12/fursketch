<?php
/**
 * Fursketch — configuration
 * -------------------------------------------------
 * Copy this file to  config/config.php  and fill in your own values.
 * NEVER commit config.php to a public repo.
 */

/* ---------- Database (get these from cPanel > MySQL Databases) ---------- */
define('DB_DRIVER', 'mysql');            // 'mysql' on your host. 'sqlite' only for local testing.
define('DB_HOST',   'localhost');
define('DB_NAME',   'yourcpanel_fursketch');
define('DB_USER',   'yourcpanel_fsuser');
define('DB_PASS',   'your-database-password');
define('DB_CHARSET','utf8mb4');

/* Only used when DB_DRIVER is 'sqlite' (local testing) */
define('DB_SQLITE_PATH', __DIR__ . '/../data/fursketch.sqlite');

/* ---------- Site ---------- */
define('SITE_NAME', 'Fursketch');
// No trailing slash. e.g. https://fursketch.com   or   http://localhost:8000
define('SITE_URL',  'http://localhost:8000');
define('SITE_EMAIL','hello@fursketch.com');       // where enquiries are sent from/to
define('CURRENCY',  'USD');                        // PayPal currency code
define('CURRENCY_SIGN', '$');

/* ---------- PayPal ----------
   Get these at https://developer.paypal.com > Apps & Credentials.
   Use the "Sandbox" tab keys while testing, then switch to "Live".        */
define('PAYPAL_MODE',          'sandbox');         // 'sandbox' or 'live'
define('PAYPAL_CLIENT_ID',     'your-paypal-client-id');
define('PAYPAL_CLIENT_SECRET', 'your-paypal-client-secret');

/* ---------- Downloads ---------- */
define('DOWNLOAD_LINK_DAYS',  30);   // how long a download link stays valid
define('DOWNLOAD_MAX_TIMES',  5);    // how many times one link may be used

/* ---------- Uploads ---------- */
define('MAX_UPLOAD_MB', 10);

/* ---------- Debug ----------
   Set to false once the site is live.                                     */
define('DEBUG', true);
