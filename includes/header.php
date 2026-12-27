<?php
require_once __DIR__ . '/../config/functions.php';
$currentUser = is_logged_in() ? current_user() : null;

$dashboardFor = [
    'user' => '/users/dashboard.php',
    'hospital' => '/admin/dashboard.php',
    'super' => '/super-admin/dashboard.php',
];
$dashboardUrl = BASE_URL . ($currentUser ? ($dashboardFor[$currentUser['role']] ?? '/index.php') : '/index.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? esc($pageTitle) . ' — BedTrack' : 'BedTrack'; ?></title>
    <link rel="stylesheet" href="<?php echo asset_url('/assets/css/style.css'); ?>">
</head>
<body>

<nav class="topnav">
  <a href="<?php echo $dashboardUrl; ?>" class="logo">
    Bed<span>Track</span>
  </a>
  <div class="nav-right">
    <?php if (!$currentUser):
      $currentScript = basename($_SERVER['SCRIPT_NAME'] ?? '');
      $isLoginPage = ($currentScript === 'login.php');
      $isSignupPage = ($currentScript === 'signup.php');
    ?>
      <a class="btn" href="<?php echo BASE_URL; ?>/index.php">Home</a>
      <?php if (!$isLoginPage): ?>
        <a class="btn" href="<?php echo BASE_URL; ?>/auth/login.php">Log in</a>
      <?php endif; ?>
      <?php if (!$isSignupPage): ?>
        <a class="btn btn-primary" href="<?php echo BASE_URL; ?>/auth/signup.php">Register</a>
      <?php endif; ?>
    <?php else: ?>
      <span class="nav-user-label" style="font-size:13px;color:var(--ink-soft);margin-right:8px;">
        <?php echo esc($currentUser['name']); ?>
      </span>
      <a class="btn btn-danger" href="<?php echo BASE_URL; ?>/auth/logout.php">Log out</a>
    <?php endif; ?>
  </div>
</nav>

<?php if ($msg = flash('success')): ?>
  <div class="flash flash-success"><div class="page"><?php echo esc($msg); ?></div></div>
<?php endif; ?>
<?php if ($msg = flash('error')): ?>
  <div class="flash flash-error"><div class="page"><?php echo esc($msg); ?></div></div>
<?php endif; ?>
