</main>

<footer class="site-footer">
  <div class="container">
    <div class="footer-grid">
      <div>
        <a class="brand" href="<?= url('index.php') ?>">Fur<span>sketch</span></a>
        <p class="small muted mt-16" style="max-width:34ch"><?= e(setting('site_tagline', 'Hand-drawn dog illustrations')) ?>. Drawn by hand, delivered as high-resolution files you can print at home or at a shop.</p>
      </div>

      <div>
        <h4>Shop</h4>
        <ul>
          <li><a href="<?= url('shop.php') ?>">All illustrations</a></li>
          <?php foreach (all('SELECT name, slug FROM categories ORDER BY sort_order LIMIT 4') as $cat): ?>
            <li><a href="<?= url('shop.php?category=' . urlencode($cat['slug'])) ?>"><?= e($cat['name']) ?></a></li>
          <?php endforeach; ?>
        </ul>
      </div>

      <div>
        <h4>Studio</h4>
        <ul>
          <li><a href="<?= url('custom.php') ?>">Custom portrait</a></li>
          <li><a href="<?= url('about.php') ?>">About</a></li>
          <li><a href="<?= url('contact.php') ?>">Contact</a></li>
          <li><a href="<?= url('licence.php') ?>">Licence &amp; terms</a></li>
        </ul>
      </div>

      <div>
        <h4>New drawings, occasionally</h4>
        <p class="small muted">No noise. Just a note when new illustrations go up.</p>
        <form class="newsletter-form" method="post" action="<?= url('subscribe.php') ?>">
          <?= csrf_field() ?>
          <label class="visually-hidden" for="nl-email">Email address</label>
          <input id="nl-email" type="email" name="email" placeholder="you@example.com" required>
          <button class="btn btn-sm" type="submit">Join</button>
        </form>
      </div>
    </div>

    <div class="footer-bottom">
      <span>&copy; <?= date('Y') ?> <?= e(SITE_NAME) ?>. All illustrations are original work.</span>
      <span>
        <?php $ig = setting('instagram_url'); if ($ig): ?>
          <a href="<?= e($ig) ?>" rel="noopener" target="_blank">Instagram</a> ·
        <?php endif; ?>
        <a href="mailto:<?= e(setting('contact_email', SITE_EMAIL)) ?>"><?= e(setting('contact_email', SITE_EMAIL)) ?></a>
      </span>
    </div>
  </div>
</footer>

<script src="<?= url('assets/js/main.js') ?>"></script>
</body>
</html>
