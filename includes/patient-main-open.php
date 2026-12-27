<main class="p-main">
  <div class="p-container">
    <?php if ($msg = flash('success')): ?>
      <div class="alert alert-success"><?php echo esc($msg); ?></div>
    <?php endif; ?>
    <?php if ($msg = flash('error')): ?>
      <div class="alert alert-error"><?php echo esc($msg); ?></div>
    <?php endif; ?>
