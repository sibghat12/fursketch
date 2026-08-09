<?php
require __DIR__ . '/includes/bootstrap.php';

$errors = [];
$old    = ['name' => '', 'email' => '', 'subject' => '', 'body' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    foreach ($old as $k => $_) {
        $old[$k] = trim($_POST[$k] ?? '');
    }

    // Honeypot — real people leave this empty.
    if (trim($_POST['website'] ?? '') !== '') {
        redirect('contact.php?sent=1');
    }

    if ($old['name'] === '')                                  $errors[] = 'Please tell me your name.';
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL))    $errors[] = 'Please enter a valid email address.';
    if (mb_strlen($old['body']) < 10)                         $errors[] = 'Please write a little more in your message.';

    if (!$errors) {
        insert('messages', [
            'name'       => $old['name'],
            'email'      => $old['email'],
            'subject'    => $old['subject'] !== '' ? $old['subject'] : 'Website enquiry',
            'body'       => $old['body'],
            'is_read'    => 0,
            'created_at' => now(),
        ]);

        send_mail(
            setting('contact_email', SITE_EMAIL),
            'New message from ' . $old['name'],
            '<p><strong>' . e($old['name']) . '</strong> &lt;' . e($old['email']) . '&gt; wrote:</p>'
            . '<p style="white-space:pre-wrap">' . e($old['body']) . '</p>'
        );

        flash('Thank you — your message is with me. I usually reply within a day.');
        redirect('contact.php');
    }
}

$pageTitle = 'Contact · ' . SITE_NAME;
require __DIR__ . '/includes/header.php';
?>

<section class="section-tight">
  <div class="container hero-grid">
    <div>
      <p class="eyebrow">Say hello</p>
      <h1 class="h1">Questions, commissions, print advice.</h1>
      <p class="lead mt-16">
        Anything about an order, a licence, or a dog you would like drawn — write below or email
        <a class="link-underline" href="mailto:<?= e(setting('contact_email', SITE_EMAIL)) ?>"><?= e(setting('contact_email', SITE_EMAIL)) ?></a>.
      </p>

      <div class="spec-list mt-32">
        <div><span class="k">Reply time</span><span>Usually within 24 hours</span></div>
        <div><span class="k">Commission quotes</span><span><a class="link-underline" href="<?= url('custom.php') ?>">Use the commission form</a></span></div>
        <div><span class="k">Lost download</span><span>Email from your order address</span></div>
      </div>
    </div>

    <div>
      <?php if ($errors): ?>
        <div class="alert alert-error">
          <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
        </div>
      <?php endif; ?>

      <form method="post" class="summary" style="background:var(--paper)" data-once>
        <?= csrf_field() ?>
        <div style="position:absolute;left:-9999px" aria-hidden="true">
          <label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label>
        </div>

        <div class="field">
          <label for="name">Your name <span class="required">*</span></label>
          <input id="name" type="text" name="name" value="<?= e($old['name']) ?>" required>
        </div>
        <div class="field">
          <label for="email">Email <span class="required">*</span></label>
          <input id="email" type="email" name="email" value="<?= e($old['email']) ?>" required>
        </div>
        <div class="field">
          <label for="subject">Subject</label>
          <input id="subject" type="text" name="subject" value="<?= e($old['subject']) ?>" placeholder="What is this about?">
        </div>
        <div class="field">
          <label for="body">Message <span class="required">*</span></label>
          <textarea id="body" name="body" required><?= e($old['body']) ?></textarea>
        </div>
        <button class="btn btn-block" type="submit">Send message</button>
      </form>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
