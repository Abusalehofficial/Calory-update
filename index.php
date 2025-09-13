<?php
declare(strict_types=1);
require_once __DIR__ . '/partials/header.php';
$flash = get_flash();
?>
<?php if ($flash): ?><div id="flash-data" data-type="<?= htmlspecialchars($flash['type']) ?>" data-message="<?= htmlspecialchars($flash['message']) ?>"></div><?php endif; ?>
<br>
<div class="card p-3">
  <h2>Welcome to <?= htmlspecialchars(APP_NAME) ?></h2>
  <p class="text-secondary">Made By Infozeen.</p>
  <?php if (empty($_SESSION['uid'])): ?>
    <a class="btn btn-primary" href="<?= BASE_URL ?>/signup">Create your account</a>
  <?php else: ?>
    <a class="btn btn-primary" href="<?= BASE_URL ?>/dashboard">Go to Dashboard</a>
  <?php endif; ?>
</div>
<?php require_once __DIR__ . '/partials/footer.php'; ?>
