<?php
require __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'Licence & terms · ' . SITE_NAME;
require __DIR__ . '/includes/header.php';
?>

<section class="section-tight">
  <div class="container container-narrow">
    <p class="eyebrow">The small print</p>
    <h1 class="h1">Licence &amp; terms</h1>

    <div class="mt-32" style="color:var(--ink-2)">
      <h2 class="h3 mt-32">What you may do</h2>
      <p><?= nl2br(e(setting('licence_text', ''))) ?></p>
      <ul class="stack" style="padding-left:18px">
        <li>Print the file as often as you like, for yourself or as a gift.</li>
        <li>Use it as a screen background, phone wallpaper or on a personal blog with credit.</li>
        <li>Have it printed by a professional print shop on your behalf.</li>
      </ul>

      <h2 class="h3 mt-32">What you may not do</h2>
      <ul class="stack" style="padding-left:18px">
        <li>Resell, licence or redistribute the file itself.</li>
        <li>Sell physical products made from the illustration.</li>
        <li>Use it in commercial branding, packaging or advertising.</li>
        <li>Claim the artwork as your own or remove the artist's credit.</li>
      </ul>
      <p class="mt-16">Need a commercial licence? Email
        <a class="link-underline" href="mailto:<?= e(setting('contact_email', SITE_EMAIL)) ?>"><?= e(setting('contact_email', SITE_EMAIL)) ?></a>
        and it can usually be arranged.</p>

      <h2 class="h3 mt-32">Payments</h2>
      <p>All payments are processed by PayPal. <?= e(SITE_NAME) ?> never sees or stores your card details.</p>

      <h2 class="h3 mt-32">Refunds</h2>
      <p>Because these are digital files delivered immediately, purchases are generally non-refundable.
         That said — if a file is faulty, will not open, or is not what was described, email within 14 days
         and it will be fixed or refunded.</p>

      <h2 class="h3 mt-32">Commissions</h2>
      <p>Custom portraits are quoted individually and paid before work begins. You will see the finished
         piece before the final files are released, and one round of small revisions is included.
         Commissions cannot be refunded once drawing has started.</p>

      <h2 class="h3 mt-32">Downloads</h2>
      <p>Download links stay valid for <?= (int) DOWNLOAD_LINK_DAYS ?> days and may be used up to
         <?= (int) DOWNLOAD_MAX_TIMES ?> times. Lost a link? Email from the address you ordered with
         and it will be re-issued.</p>

      <h2 class="h3 mt-32">Privacy</h2>
      <p>Your email address is used to deliver your order and answer your messages. Reference photos you
         upload for a commission are used only to draw your portrait. Nothing is sold or shared.</p>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
