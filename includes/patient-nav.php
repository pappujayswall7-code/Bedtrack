<?php
$navLinks = [
    'dashboard' => ['Dashboard', '/users/dashboard.php'],
    'hospitals' => ['Browse hospitals', '/users/hospitals.php'],
    'bookings' => ['My bookings', '/users/my-bookings.php'],
    'profile' => ['Profile', '/users/profile.php'],
];
$firstName = $u ? explode(' ', $u['name'])[0] : '';
?>
<header class="p-header">
  <a href="<?php echo BASE_URL; ?>/users/dashboard.php" class="p-brand">Bed<span>Track</span></a>
  <div class="p-header-right">
    <?php if ($firstName !== ''): ?>
      <span class="p-greeting">Hi, <?php echo esc($firstName); ?></span>
    <?php endif; ?>
    <a class="btn btn-danger" href="<?php echo BASE_URL; ?>/auth/logout.php">Log out</a>
  </div>
</header>

<nav class="p-sidebar">
  <div class="p-sidebar-head">
    <h2>Patient</h2>
    <p>Manage your care</p>
  </div>
  <ul class="p-nav-list">
    <?php foreach ($navLinks as $key => $link): $isActive = ($active ?? '') === $key; ?>
      <li>
        <a class="p-nav-link <?php echo $isActive ? 'active' : ''; ?>" href="<?php echo BASE_URL . $link[1]; ?>">
          <?php echo esc($link[0]); ?>
        </a>
      </li>
    <?php endforeach; ?>
  </ul>
</nav>

<nav class="p-bottom-nav">
  <?php foreach ($navLinks as $key => $link): $isActive = ($active ?? '') === $key; ?>
    <a class="p-bottom-link <?php echo $isActive ? 'active' : ''; ?>" href="<?php echo BASE_URL . $link[1]; ?>">
      <?php echo esc($link[0]); ?>
    </a>
  <?php endforeach; ?>
</nav>
