<?php
require __DIR__ . '/includes/bootstrap.php';

$STYLES = [
    'line'        => ['Line portrait',   'Single-weight ink line. Clean and graphic.'],
    'watercolour' => ['Watercolour',     'Soft washes over a pencil drawing.'],
    'full-colour' => ['Full colour',     'Fully rendered, richest detail.'],
];
$SIZES = [
    'head'      => ['Head & shoulders', 'The classic. Best for one dog.'],
    'half'      => ['Half body',        'A little more of them in frame.'],
    'full-body' => ['Full body',        'Whole dog, tail included.'],
];
$BACKGROUNDS = [
    'plain'   => ['Plain',   'Off-white. Lets the dog do the work.'],
    'colour'  => ['Colour',  'One flat tone of your choosing.'],
    'scene'   => ['Scene',   'A simple suggested setting.'],
];

$errors = [];
$old = [
    'customer_name' => '', 'customer_email' => '', 'pet_name' => '', 'pet_breed' => '',
    'style' => 'line', 'size' => 'head', 'background' => 'plain', 'pets_count' => '1', 'notes' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    foreach ($old as $k => $_) {
        $old[$k] = trim($_POST[$k] ?? '');
    }
    if (trim($_POST['website'] ?? '') !== '') {   // honeypot
        redirect('custom.php');
    }

    if ($old['customer_name'] === '')                                $errors[] = 'Please tell me your name.';
    if (!filter_var($old['customer_email'], FILTER_VALIDATE_EMAIL))  $errors[] = 'Please enter a valid email address.';
    if (!isset($STYLES[$old['style']]))                              $errors[] = 'Please choose a style.';
    if (!isset($SIZES[$old['size']]))                                $errors[] = 'Please choose a crop.';
    if (!isset($BACKGROUNDS[$old['background']]))                    $old['background'] = 'plain';

    $petsCount = max(1, min(5, (int) $old['pets_count']));

    /* photos — at least one is needed to draw from */
    $photos = [];
    if (!empty($_FILES['photos']['name'][0])) {
        $count = min(3, count($_FILES['photos']['name']));
        for ($i = 0; $i < $count; $i++) {
            if (($_FILES['photos']['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $single = [
                'name'     => $_FILES['photos']['name'][$i],
                'type'     => $_FILES['photos']['type'][$i],
                'tmp_name' => $_FILES['photos']['tmp_name'][$i],
                'error'    => $_FILES['photos']['error'][$i],
                'size'     => $_FILES['photos']['size'][$i],
            ];
            $err   = null;
            $saved = save_image($single, 'commissions', $err);
            if ($saved) {
                $photos[] = $saved;
            } elseif ($err) {
                $errors[] = $err;
            }
        }
    }
    if (!$photos) {
        $errors[] = 'Please attach at least one clear photo of your dog.';
    }

    if (!$errors) {
        $reference = make_reference('FC');
        $payToken  = random_token(24);

        $id = insert('commissions', [
            'reference'      => $reference,
            'customer_name'  => $old['customer_name'],
            'customer_email' => $old['customer_email'],
            'pet_name'       => $old['pet_name'],
            'pet_breed'      => $old['pet_breed'],
            'style'          => $old['style'],
            'size'           => $old['size'],
            'background'     => $old['background'],
            'pets_count'     => $petsCount,
            'notes'          => $old['notes'],
            'photo_1'        => $photos[0] ?? null,
            'photo_2'        => $photos[1] ?? null,
            'photo_3'        => $photos[2] ?? null,
            'status'         => 'new',
            'pay_token'      => $payToken,
            'created_at'     => now(),
        ]);

        send_mail(
            $old['customer_email'],
            'Your commission request · ' . $reference,
            '<p>Thank you, ' . e($old['customer_name']) . '.</p>'
            . '<p>Your request for a custom portrait is in. Your reference is <strong>' . e($reference) . '</strong>.</p>'
            . '<p>' . e(setting('commission_note', '')) . '</p>'
            . '<p>You can check the status of your commission any time here:<br>'
            . '<a href="' . url('commission.php?token=' . urlencode($payToken)) . '">View my commission</a></p>'
        );

        send_mail(
            setting('contact_email', SITE_EMAIL),
            'New commission request ' . $reference,
            '<p><strong>' . e($old['customer_name']) . '</strong> (' . e($old['customer_email']) . ') requested a portrait.</p>'
            . '<p>Style: ' . e($old['style']) . ' · Crop: ' . e($old['size']) . ' · Dogs: ' . $petsCount . '</p>'
            . '<p><a href="' . url('admin/commission-view.php?id=' . (int) $id) . '">Open it in the admin panel</a></p>'
        );

        redirect('custom.php?sent=' . urlencode($reference));
    }
}

$sentRef   = trim($_GET['sent'] ?? '');
$pageTitle = 'Custom dog portrait · ' . SITE_NAME;
require __DIR__ . '/includes/header.php';
?>

<?php if ($sentRef !== ''): ?>
<section class="section">
  <div class="container container-narrow center">
    <p class="eyebrow">Request received</p>
    <h1 class="h1">Thank you — I have your dog.</h1>
    <p class="lead mt-16">
      Your reference is <strong><?= e($sentRef) ?></strong>. A confirmation is on its way to your inbox,
      and you will have a quote within 24 hours. Nothing is charged until you approve it.
    </p>
    <p class="mt-32">
      <a class="btn" href="<?= url('shop.php') ?>">Browse the shop meanwhile</a>
    </p>
  </div>
</section>
<?php else: ?>

<section class="section-tight">
  <div class="container">
    <div class="hero-grid">
      <div>
        <p class="eyebrow">Custom portraits</p>
        <h1 class="h1">Your dog, drawn by hand.</h1>
        <p class="lead mt-16"><?= e(setting('commission_intro', '')) ?></p>

        <div class="steps mt-48" style="grid-template-columns:1fr;gap:22px">
          <div class="step">
            <h3>Send your photos</h3>
            <p>Good light, at eye level, and as close as your dog will allow. Up to three photos.</p>
          </div>
          <div class="step">
            <h3>Get a quote</h3>
            <p>Within 24 hours, by email. It depends on style, crop and how many dogs are in frame.</p>
          </div>
          <div class="step">
            <h3>Approve and pay</h3>
            <p>One secure PayPal payment. Then drawing starts, and your files arrive in 5–10 days.</p>
          </div>
        </div>
      </div>

      <div class="hero-art" style="aspect-ratio:1/1">
        <img src="<?= url('assets/img/samples/sample-2.svg') ?>" alt="Example custom portrait">
      </div>
    </div>
  </div>
</section>

<section class="section section-alt">
  <div class="container container-narrow">
    <h2 class="h2 center mb-32">Tell me about your dog</h2>

    <?php if ($errors): ?>
      <div class="alert alert-error">
        <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="summary" style="background:var(--paper)" data-once>
      <?= csrf_field() ?>
      <div style="position:absolute;left:-9999px" aria-hidden="true">
        <label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label>
      </div>

      <div class="field-row">
        <div class="field">
          <label for="cname">Your name <span class="required">*</span></label>
          <input id="cname" type="text" name="customer_name" value="<?= e($old['customer_name']) ?>" required>
        </div>
        <div class="field">
          <label for="cemail">Email <span class="required">*</span></label>
          <input id="cemail" type="email" name="customer_email" value="<?= e($old['customer_email']) ?>" required>
        </div>
      </div>

      <div class="field-row">
        <div class="field">
          <label for="pname">Your dog's name</label>
          <input id="pname" type="text" name="pet_name" value="<?= e($old['pet_name']) ?>" placeholder="Biscuit">
        </div>
        <div class="field">
          <label for="pbreed">Breed (or best guess)</label>
          <input id="pbreed" type="text" name="pet_breed" value="<?= e($old['pet_breed']) ?>" placeholder="Border terrier-ish">
        </div>
      </div>

      <div class="field">
        <span class="label">Style <span class="required">*</span></span>
        <div class="option-grid">
          <?php foreach ($STYLES as $key => [$label, $note]): ?>
            <label class="option">
              <input type="radio" name="style" value="<?= e($key) ?>" <?= $old['style'] === $key ? 'checked' : '' ?>>
              <span class="option-title"><?= e($label) ?></span>
              <span class="option-note"><?= e($note) ?></span>
            </label>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="field">
        <span class="label">Crop <span class="required">*</span></span>
        <div class="option-grid">
          <?php foreach ($SIZES as $key => [$label, $note]): ?>
            <label class="option">
              <input type="radio" name="size" value="<?= e($key) ?>" <?= $old['size'] === $key ? 'checked' : '' ?>>
              <span class="option-title"><?= e($label) ?></span>
              <span class="option-note"><?= e($note) ?></span>
            </label>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="field">
        <span class="label">Background</span>
        <div class="option-grid">
          <?php foreach ($BACKGROUNDS as $key => [$label, $note]): ?>
            <label class="option">
              <input type="radio" name="background" value="<?= e($key) ?>" <?= $old['background'] === $key ? 'checked' : '' ?>>
              <span class="option-title"><?= e($label) ?></span>
              <span class="option-note"><?= e($note) ?></span>
            </label>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="field" style="max-width:220px">
        <label for="pets">How many dogs in the portrait?</label>
        <select id="pets" name="pets_count">
          <?php for ($i = 1; $i <= 5; $i++): ?>
            <option value="<?= $i ?>" <?= (int) $old['pets_count'] === $i ? 'selected' : '' ?>><?= $i ?></option>
          <?php endfor; ?>
        </select>
      </div>

      <div class="field">
        <label for="photos">Reference photos <span class="required">*</span></label>
        <input id="photos" type="file" name="photos[]" accept="image/*" multiple
               data-preview-target="#photo-preview" required>
        <p class="help">Up to 3 images, max <?= (int) MAX_UPLOAD_MB ?>MB each. JPG, PNG or WEBP.</p>
        <div id="photo-preview" class="flex gap-12 wrap mt-16"></div>
      </div>

      <div class="field">
        <label for="notes">Anything I should know?</label>
        <textarea id="notes" name="notes" placeholder="A favourite toy, a collar colour, the ear that never sits right…"><?= e($old['notes']) ?></textarea>
      </div>

      <button class="btn btn-block" type="submit">Request a quote</button>
      <p class="small muted mt-16" style="text-align:center"><?= e(setting('commission_note', '')) ?></p>
    </form>
  </div>
</section>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
