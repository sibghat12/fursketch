<?php
/**
 * Fursketch — browser installer.
 *
 * Open  https://yourdomain.com/install.php  in a browser, fill in one form,
 * and this will:
 *    1. test the database connection
 *    2. create every table and the demo content
 *    3. create your admin account
 *    4. write config/config.php for you
 *
 * DELETE THIS FILE once the site is running. It refuses to run if
 * config/config.php already exists, so it cannot be used to hijack a live site.
 */

declare(strict_types=1);

define('ROOT', __DIR__);
define('CONFIG_FILE', ROOT . '/config/config.php');
define('SAMPLE_FILE', ROOT . '/config/config.sample.php');
define('SCHEMA_FILE', ROOT . '/sql/fursketch.sql');

session_start();
error_reporting(E_ALL);
ini_set('display_errors', '1');

$installed = is_file(CONFIG_FILE);
$errors    = [];
$done      = false;
$summary   = [];

/* ------------------------------------------------------------------ */
/* Environment checks                                                   */
/* ------------------------------------------------------------------ */
$checks = [
    ['PHP 8.0 or newer',            version_compare(PHP_VERSION, '8.0.0', '>='), 'You are on PHP ' . PHP_VERSION . '. Raise it in cPanel → MultiPHP Manager.'],
    ['PDO MySQL driver',            extension_loaded('pdo_mysql'),               'Enable pdo_mysql in cPanel → Select PHP Version → Extensions.'],
    ['cURL (needed for PayPal)',    extension_loaded('curl'),                    'Enable curl in cPanel → Select PHP Version → Extensions.'],
    ['GD (image watermarking)',     extension_loaded('gd'),                      'Optional — without it previews are saved without a watermark.'],
    ['config/ folder is writable',  is_writable(ROOT . '/config'),               'Set the config folder to 755 in File Manager → Change Permissions.'],
    ['uploads/ folder is writable', is_writable(ROOT . '/uploads'),              'Set the uploads folder to 755.'],
    ['downloads/ folder writable',  is_writable(ROOT . '/downloads'),            'Set the downloads folder to 755.'],
    ['Schema file present',         is_file(SCHEMA_FILE),                        'sql/fursketch.sql is missing from the upload.'],
];
$blocking = false;
foreach ($checks as [$label, $ok, $hint]) {
    if (!$ok && !str_starts_with($hint, 'Optional')) {
        $blocking = true;
    }
}

/* ------------------------------------------------------------------ */
/* Helpers                                                              */
/* ------------------------------------------------------------------ */
function esc($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Split a .sql dump into statements, respecting quoted strings. */
function split_sql(string $sql): array
{
    $statements = [];
    $buffer     = '';
    $inSingle   = false;
    $inDouble   = false;
    $len        = strlen($sql);

    for ($i = 0; $i < $len; $i++) {
        $ch = $sql[$i];

        /* skip -- comments when not inside a string */
        if (!$inSingle && !$inDouble && $ch === '-' && ($sql[$i + 1] ?? '') === '-') {
            while ($i < $len && $sql[$i] !== "\n") { $i++; }
            continue;
        }

        if ($ch === "'" && !$inDouble) {
            $backslashes = 0;
            for ($j = $i - 1; $j >= 0 && $sql[$j] === '\\'; $j--) { $backslashes++; }
            if ($backslashes % 2 === 0) { $inSingle = !$inSingle; }
        } elseif ($ch === '"' && !$inSingle) {
            $backslashes = 0;
            for ($j = $i - 1; $j >= 0 && $sql[$j] === '\\'; $j--) { $backslashes++; }
            if ($backslashes % 2 === 0) { $inDouble = !$inDouble; }
        }

        if ($ch === ';' && !$inSingle && !$inDouble) {
            $trimmed = trim($buffer);
            if ($trimmed !== '') { $statements[] = $trimmed; }
            $buffer = '';
            continue;
        }

        $buffer .= $ch;
    }

    $trimmed = trim($buffer);
    if ($trimmed !== '') { $statements[] = $trimmed; }

    return $statements;
}

/** Build config.php from the sample, replacing the define() values. */
function build_config(array $v): string
{
    $tpl = file_get_contents(SAMPLE_FILE);
    if ($tpl === false) {
        return '';
    }
    $map = [
        'DB_DRIVER'            => 'mysql',
        'DB_HOST'              => $v['db_host'],
        'DB_NAME'              => $v['db_name'],
        'DB_USER'              => $v['db_user'],
        'DB_PASS'              => $v['db_pass'],
        'SITE_NAME'            => $v['site_name'],
        'SITE_URL'             => $v['site_url'],
        'SITE_EMAIL'           => $v['admin_email'],
        'CURRENCY'             => $v['currency'],
        'CURRENCY_SIGN'        => $v['currency_sign'],
        'PAYPAL_MODE'          => $v['paypal_mode'],
        'PAYPAL_CLIENT_ID'     => $v['paypal_id'],
        'PAYPAL_CLIENT_SECRET' => $v['paypal_secret'],
    ];

    foreach ($map as $const => $value) {
        $quoted  = "'" . str_replace(["\\", "'"], ["\\\\", "\\'"], (string) $value) . "'";
        $pattern = "/define\(\s*'" . preg_quote($const, '/') . "'\s*,\s*'[^']*'\s*\)/";
        $tpl     = preg_replace($pattern, "define('" . $const . "', " . $quoted . ")", $tpl, 1);
    }

    /* debug off by default on a real install */
    $tpl = preg_replace("/define\(\s*'DEBUG'\s*,\s*true\s*\)/", "define('DEBUG', false)", $tpl, 1);

    return $tpl;
}

/* ------------------------------------------------------------------ */
/* Defaults                                                             */
/* ------------------------------------------------------------------ */
$guessUrl = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http')
          . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost')
          . rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');

$form = [
    'db_host'       => 'localhost',
    'db_name'       => '',
    'db_user'       => '',
    'db_pass'       => '',
    'site_name'     => 'Fursketch',
    'site_url'      => $guessUrl,
    'currency'      => 'USD',
    'currency_sign' => '$',
    'admin_name'    => '',
    'admin_email'   => '',
    'admin_pass'    => '',
    'admin_pass2'   => '',
    'paypal_mode'   => 'sandbox',
    'paypal_id'     => '',
    'paypal_secret' => '',
    'demo'          => '1',
];

/* ------------------------------------------------------------------ */
/* Run the install                                                      */
/* ------------------------------------------------------------------ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$installed && !$blocking) {

    foreach ($form as $k => $default) {
        $form[$k] = isset($_POST[$k]) ? trim((string) $_POST[$k]) : ($k === 'demo' ? '' : $default);
    }

    if ($form['db_name'] === '')                                        $errors[] = 'Enter the database name.';
    if ($form['db_user'] === '')                                        $errors[] = 'Enter the database username.';
    if ($form['site_url'] === '')                                       $errors[] = 'Enter the site address.';
    if ($form['admin_name'] === '')                                     $errors[] = 'Enter your name.';
    if (!filter_var($form['admin_email'], FILTER_VALIDATE_EMAIL))       $errors[] = 'Enter a valid email address to sign in with.';
    if (strlen($form['admin_pass']) < 10)                               $errors[] = 'Your admin password needs at least 10 characters.';
    if ($form['admin_pass'] !== $form['admin_pass2'])                   $errors[] = 'The two passwords do not match.';
    if (!in_array($form['paypal_mode'], ['sandbox', 'live'], true))     $form['paypal_mode'] = 'sandbox';

    $form['site_url'] = rtrim($form['site_url'], '/');

    /* --- connect --- */
    $pdo = null;
    if (!$errors) {
        try {
            $pdo = new PDO(
                'mysql:host=' . $form['db_host'] . ';dbname=' . $form['db_name'] . ';charset=utf8mb4',
                $form['db_user'],
                $form['db_pass'],
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]
            );
        } catch (PDOException $ex) {
            $errors[] = 'Could not connect to the database: ' . $ex->getMessage();
            $errors[] = 'Tip: on cPanel the real names are prefixed, e.g. "myaccount_fursketch" and "myaccount_fsuser". '
                      . 'Also check the user was added to the database with ALL PRIVILEGES.';
        }
    }

    /* --- import the schema --- */
    if (!$errors && $pdo) {
        $existing = $pdo->query("SHOW TABLES LIKE 'products'")->fetchColumn();
        if ($existing) {
            $errors[] = 'This database already contains Fursketch tables. '
                      . 'Either use an empty database, or drop the existing tables in phpMyAdmin first.';
        }
    }

    if (!$errors && $pdo) {
        $sql = (string) file_get_contents(SCHEMA_FILE);
        try {
            foreach (split_sql($sql) as $statement) {
                if (stripos($statement, 'SET ') === 0) { continue; }
                $pdo->exec($statement);
            }
            $summary[] = 'Created ' . (int) $pdo->query('SELECT COUNT(*) FROM information_schema.tables '
                       . "WHERE table_schema = DATABASE()")->fetchColumn() . ' tables';
        } catch (PDOException $ex) {
            $errors[] = 'Import failed: ' . $ex->getMessage();
        }
    }

    /* --- demo content --- */
    if (!$errors && $pdo && $form['demo'] !== '1') {
        $pdo->exec('DELETE FROM products');
        $summary[] = 'Removed the demo illustrations';
    } elseif (!$errors && $pdo) {
        $summary[] = '8 demo illustrations added (delete them any time in the admin panel)';
    }

    /* --- admin account --- */
    if (!$errors && $pdo) {
        $pdo->exec('DELETE FROM admins');
        $stmt = $pdo->prepare('INSERT INTO admins (name, email, password_hash, created_at) VALUES (?,?,?,?)');
        $stmt->execute([
            $form['admin_name'],
            $form['admin_email'],
            password_hash($form['admin_pass'], PASSWORD_DEFAULT),
            gmdate('Y-m-d H:i:s'),
        ]);
        $stmt = $pdo->prepare('UPDATE settings SET setting_value = ? WHERE setting_key = ?');
        $stmt->execute([$form['admin_email'], 'contact_email']);
        $summary[] = 'Admin account created for ' . $form['admin_email'];
    }

    /* --- write config.php --- */
    if (!$errors) {
        $config = build_config($form);
        if ($config === '' || !str_contains($config, $form['db_name'])) {
            $errors[] = 'Could not build config.php from the sample file. Is config/config.sample.php intact?';
        } elseif (file_put_contents(CONFIG_FILE, $config) === false) {
            $errors[] = 'Could not write config/config.php. Set the config folder to 755 in File Manager and try again.';
        } else {
            @chmod(CONFIG_FILE, 0644);
            $summary[] = 'config/config.php written';
            $done      = true;
        }
    }
}

$paypalConfigured = $form['paypal_id'] !== '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Install Fursketch</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500&family=Playfair+Display:wght@400;500&display=swap" rel="stylesheet">
<style>
  :root{--paper:#fff;--paper2:#F7F5F2;--ink:#14110F;--ink2:#453E3A;--muted:#8A827C;--line:#E7E2DC;
        --accent:#A8502A;--green:#3F7D53;--red:#B03A2E;--amber:#B07A20}
  *,*::before,*::after{box-sizing:border-box}
  body{margin:0;background:var(--paper2);color:var(--ink);
       font:15px/1.6 Inter,-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif}
  a{color:var(--accent)}
  .wrap{max-width:820px;margin:0 auto;padding:44px 20px 80px}
  .logo{font-family:"Playfair Display",Georgia,serif;font-size:2rem;text-align:center;display:block;
        color:var(--ink);text-decoration:none}
  .logo span{color:var(--accent)}
  .sub{text-align:center;color:var(--muted);margin:6px 0 34px}
  .card{background:var(--paper);border:1px solid var(--line);border-radius:10px;padding:26px;margin-bottom:20px}
  h2{font-size:1.05rem;margin:0 0 16px;font-weight:500}
  h3{font-size:.72rem;letter-spacing:.16em;text-transform:uppercase;color:var(--muted);
     margin:26px 0 14px;font-weight:500}
  h3:first-child{margin-top:0}
  label{display:block;font-size:.72rem;letter-spacing:.12em;text-transform:uppercase;color:var(--muted);margin-bottom:6px}
  input,select{width:100%;padding:11px 13px;border:1px solid var(--line);border-radius:5px;font:inherit;background:#fff}
  input:focus,select:focus{outline:none;border-color:var(--ink);box-shadow:0 0 0 3px rgba(20,17,15,.06)}
  .field{margin-bottom:16px}
  .row{display:grid;grid-template-columns:1fr 1fr;gap:16px}
  .help{font-size:.8rem;color:var(--muted);margin:6px 0 0}
  .btn{display:inline-flex;align-items:center;justify-content:center;width:100%;padding:14px 22px;
       border:1px solid var(--ink);background:var(--ink);color:#fff;border-radius:6px;font-size:.9rem;cursor:pointer}
  .btn:hover{background:var(--accent);border-color:var(--accent)}
  .btn[disabled]{opacity:.4;cursor:not-allowed}
  .btn-outline{background:transparent;color:var(--ink);border-color:var(--line);text-decoration:none}
  .alert{padding:13px 16px;border:1px solid var(--line);border-left-width:3px;border-radius:6px;
         background:#fff;margin-bottom:16px;font-size:.9rem}
  .alert-error{border-left-color:var(--red)}
  .alert-ok{border-left-color:var(--green)}
  .alert-info{border-left-color:var(--accent)}
  .check{display:flex;gap:10px;padding:9px 0;border-bottom:1px solid var(--line);font-size:.9rem}
  .check:last-child{border-bottom:none}
  .mark{flex:none;width:16px}
  .ok{color:var(--green)}.bad{color:var(--red)}.warn{color:var(--amber)}
  .hint{font-size:.8rem;color:var(--muted)}
  .inline{display:flex;align-items:center;gap:9px;font-size:.9rem;color:var(--ink2)}
  .inline input{width:auto}
  ul.tidy{margin:0;padding-left:20px}
  ul.tidy li{margin-bottom:7px}
  code{background:var(--paper2);padding:2px 6px;border-radius:4px;font-size:.86em}
  @media(max-width:640px){.row{grid-template-columns:1fr}}
</style>
</head>
<body>
<div class="wrap">
  <a class="logo" href="./">Fur<span>sketch</span></a>
  <p class="sub">Installer</p>

  <?php if ($installed && !$done): ?>
    <div class="card">
      <div class="alert alert-info">
        <strong>Already installed.</strong> <code>config/config.php</code> exists, so the installer is locked.
      </div>
      <p>If you need to start over, delete <code>config/config.php</code> in File Manager and reload this page.</p>
      <p class="hint">Otherwise please delete <code>install.php</code> — it should not stay on a live site.</p>
      <p style="margin-top:20px"><a class="btn btn-outline" href="./">Open the shop</a></p>
    </div>

  <?php elseif ($done): ?>
    <div class="card">
      <div class="alert alert-ok"><strong>Fursketch is installed.</strong></div>
      <ul class="tidy">
        <?php foreach ($summary as $line): ?><li><?= esc($line) ?></li><?php endforeach; ?>
      </ul>

      <h3>One last thing</h3>
      <div class="alert alert-error">
        Delete <code>install.php</code> now, in cPanel File Manager. Leaving it there is a security hole.
      </div>

      <?php if (!$paypalConfigured): ?>
        <div class="alert alert-info">
          PayPal is not connected yet, so checkout is disabled. Add your client ID and secret to
          <code>config/config.php</code> when you have them — everything else already works.
        </div>
      <?php endif; ?>

      <div class="row" style="margin-top:22px">
        <a class="btn" href="admin/login.php">Sign in to the admin panel</a>
        <a class="btn btn-outline" href="./">View the shop</a>
      </div>
    </div>

  <?php else: ?>

    <div class="card">
      <h2>Server check</h2>
      <?php foreach ($checks as [$label, $ok, $hint]): ?>
        <div class="check">
          <span class="mark <?= $ok ? 'ok' : (str_starts_with($hint, 'Optional') ? 'warn' : 'bad') ?>">
            <?= $ok ? '&#10003;' : '&#33;' ?></span>
          <span>
            <?= esc($label) ?>
            <?php if (!$ok): ?><div class="hint"><?= esc($hint) ?></div><?php endif; ?>
          </span>
        </div>
      <?php endforeach; ?>
      <?php if ($blocking): ?>
        <div class="alert alert-error" style="margin-top:16px">
          Fix the items marked in red above, then reload this page.
        </div>
      <?php endif; ?>
    </div>

    <?php if ($errors): ?>
      <div class="card">
        <div class="alert alert-error"><strong>That did not work:</strong></div>
        <ul class="tidy">
          <?php foreach ($errors as $err): ?><li><?= esc($err) ?></li><?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form method="post">
      <div class="card">
        <h3>Your database</h3>
        <p class="help" style="margin-top:-8px;margin-bottom:16px">
          From cPanel → MySQL® Databases. Remember cPanel adds a prefix, so the real names look like
          <code>myaccount_fursketch</code> and <code>myaccount_fsuser</code>.
        </p>
        <div class="row">
          <div class="field">
            <label for="db_host">Database host</label>
            <input id="db_host" name="db_host" value="<?= esc($form['db_host']) ?>">
            <p class="help">Almost always <code>localhost</code>.</p>
          </div>
          <div class="field">
            <label for="db_name">Database name</label>
            <input id="db_name" name="db_name" value="<?= esc($form['db_name']) ?>" required placeholder="myaccount_fursketch">
          </div>
        </div>
        <div class="row">
          <div class="field">
            <label for="db_user">Database user</label>
            <input id="db_user" name="db_user" value="<?= esc($form['db_user']) ?>" required placeholder="myaccount_fsuser">
          </div>
          <div class="field">
            <label for="db_pass">Database password</label>
            <input id="db_pass" name="db_pass" type="password" value="<?= esc($form['db_pass']) ?>">
          </div>
        </div>

        <h3>Your shop</h3>
        <div class="row">
          <div class="field">
            <label for="site_name">Shop name</label>
            <input id="site_name" name="site_name" value="<?= esc($form['site_name']) ?>">
          </div>
          <div class="field">
            <label for="site_url">Web address</label>
            <input id="site_url" name="site_url" value="<?= esc($form['site_url']) ?>" required>
            <p class="help">No trailing slash. Detected automatically — change it if wrong.</p>
          </div>
        </div>
        <div class="row">
          <div class="field">
            <label for="currency">Currency code</label>
            <select id="currency" name="currency">
              <?php foreach (['USD' => 'US Dollar', 'GBP' => 'Pound Sterling', 'EUR' => 'Euro',
                              'CAD' => 'Canadian Dollar', 'AUD' => 'Australian Dollar'] as $code => $label): ?>
                <option value="<?= $code ?>" <?= $form['currency'] === $code ? 'selected' : '' ?>><?= $code ?> — <?= esc($label) ?></option>
              <?php endforeach; ?>
            </select>
            <p class="help">Must be a currency your PayPal account accepts.</p>
          </div>
          <div class="field">
            <label for="currency_sign">Currency symbol</label>
            <input id="currency_sign" name="currency_sign" value="<?= esc($form['currency_sign']) ?>" maxlength="4">
          </div>
        </div>
        <label class="inline">
          <input type="checkbox" name="demo" value="1" <?= $form['demo'] === '1' ? 'checked' : '' ?>>
          <span>Include 8 demo illustrations so I can see how it looks</span>
        </label>

        <h3>Your admin login</h3>
        <div class="row">
          <div class="field">
            <label for="admin_name">Your name</label>
            <input id="admin_name" name="admin_name" value="<?= esc($form['admin_name']) ?>" required>
          </div>
          <div class="field">
            <label for="admin_email">Email (you sign in with this)</label>
            <input id="admin_email" name="admin_email" type="email" value="<?= esc($form['admin_email']) ?>" required>
          </div>
        </div>
        <div class="row">
          <div class="field">
            <label for="admin_pass">Password</label>
            <input id="admin_pass" name="admin_pass" type="password" required minlength="10">
            <p class="help">At least 10 characters. A short phrase works well.</p>
          </div>
          <div class="field">
            <label for="admin_pass2">Repeat password</label>
            <input id="admin_pass2" name="admin_pass2" type="password" required minlength="10">
          </div>
        </div>

        <h3>PayPal <span style="text-transform:none;letter-spacing:0">— optional, you can add this later</span></h3>
        <div class="field">
          <label for="paypal_mode">Mode</label>
          <select id="paypal_mode" name="paypal_mode">
            <option value="sandbox" <?= $form['paypal_mode'] === 'sandbox' ? 'selected' : '' ?>>Sandbox — for testing</option>
            <option value="live"    <?= $form['paypal_mode'] === 'live'    ? 'selected' : '' ?>>Live — take real money</option>
          </select>
        </div>
        <div class="row">
          <div class="field">
            <label for="paypal_id">Client ID</label>
            <input id="paypal_id" name="paypal_id" value="<?= esc($form['paypal_id']) ?>" placeholder="leave empty for now">
          </div>
          <div class="field">
            <label for="paypal_secret">Secret</label>
            <input id="paypal_secret" name="paypal_secret" type="password" value="<?= esc($form['paypal_secret']) ?>">
          </div>
        </div>
        <p class="help">From <a href="https://developer.paypal.com" target="_blank" rel="noopener">developer.paypal.com</a> → Apps &amp; Credentials.</p>

        <button class="btn" type="submit" style="margin-top:24px" <?= $blocking ? 'disabled' : '' ?>>
          Install Fursketch
        </button>
      </div>
    </form>
  <?php endif; ?>

  <p class="sub" style="margin-top:8px">Stuck? Everything here is explained in SETUP-GUIDE.md.</p>
</div>
</body>
</html>
