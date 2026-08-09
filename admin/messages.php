<?php
require __DIR__ . '/includes/auth.php';
require_admin();
require __DIR__ . '/includes/layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id     = (int) ($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($action === 'read' && $id)      { update('messages', ['is_read' => 1], 'id = ?', [$id]); }
    if ($action === 'unread' && $id)    { update('messages', ['is_read' => 0], 'id = ?', [$id]); }
    if ($action === 'delete' && $id)    { q('DELETE FROM messages WHERE id = ?', [$id]); flash('Message deleted.'); }
    if ($action === 'read-all')         { q('UPDATE messages SET is_read = 1'); flash('All marked as read.'); }

    redirect('admin/messages.php');
}

$messages = all('SELECT * FROM messages ORDER BY id DESC LIMIT 200');
$unread   = (int) scalar('SELECT COUNT(*) FROM messages WHERE is_read = 0');

admin_header('Messages', $unread . ' unread of ' . count($messages));
?>

<?php if ($unread): ?>
  <form method="post" data-page-action>
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="read-all">
    <button class="btn btn-outline" type="submit">Mark all read</button>
  </form>
<?php endif; ?>

<?php if (!$messages): ?>
  <div class="card"><div class="empty">No messages yet. The contact form on the site feeds this page.</div></div>
<?php else: ?>
  <?php foreach ($messages as $m): ?>
    <div class="card" style="margin-bottom:14px;<?= $m['is_read'] ? '' : 'border-left:3px solid var(--accent)' ?>">
      <div class="flex gap-12 wrap items-center">
        <div>
          <div class="row-title"><?= e($m['subject'] ?: 'No subject') ?></div>
          <div class="row-sub">
            <?= e($m['name']) ?> ·
            <a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a> ·
            <?= e(date('j M Y, H:i', strtotime($m['created_at']))) ?>
          </div>
        </div>
        <div class="right flex gap-8">
          <a class="btn btn-sm btn-outline" href="mailto:<?= e($m['email']) ?>?subject=<?= rawurlencode('Re: ' . ($m['subject'] ?: 'your message')) ?>">Reply</a>
          <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= $m['is_read'] ? 'unread' : 'read' ?>">
            <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
            <button class="btn btn-sm btn-outline" type="submit"><?= $m['is_read'] ? 'Mark unread' : 'Mark read' ?></button>
          </form>
          <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
            <button class="linkish" type="submit" data-confirm="Delete this message?">Delete</button>
          </form>
        </div>
      </div>
      <p class="mt-16" style="white-space:pre-wrap"><?= e($m['body']) ?></p>
    </div>
  <?php endforeach; ?>
<?php endif; ?>

<?php admin_footer(); ?>
