<?php
require_once __DIR__ . '/../config/functions.php';
require_role('user');
$u = current_user();

$id = (int)($_GET['id'] ?? 0);
$h = hospital_by_id($id);
if (!$h || $h['status'] !== 'approved') {
    flash('error', 'That hospital could not be found.');
    redirect('/users/hospitals.php');
}

$cats = categories_of_hospital($id);
$specs = array_filter(array_map('trim', explode(',', $h['specializations'])));
$cover = hospital_cover_photo($id, $h['cover_photo'] ?? '') ?: DEFAULT_HOSPITAL_COVER;

$active = 'hospitals';
$pageTitle = $h['name'];
include __DIR__ . '/../includes/patient-head.php';
include __DIR__ . '/../includes/patient-nav.php';
include __DIR__ . '/../includes/patient-main-open.php';
?>
    <div class="page-head page-head-row">
      <div>
        <a href="<?php echo BASE_URL; ?>/users/hospitals.php" class="back-link">&larr; Back to hospitals</a>
        <h1 class="page-title"><?php echo esc($h['name']); ?></h1>
        <p class="page-sub"><?php echo esc($h['city']); ?> &middot; <?php echo esc($h['type']); ?> Hospital</p>
      </div>
      <a href="<?php echo BASE_URL; ?>/users/book-bed.php?hospital_id=<?php echo $h['id']; ?>" class="btn btn-primary btn-lg">Book a bed here</a>
    </div>

    <div class="panel">
      <div class="detail-cover">
        <img src="<?php echo esc($cover); ?>" alt="<?php echo esc($h['name']); ?>">
      </div>
      <div class="panel-body detail-specs">
        <h3>Specializations</h3>
        <div class="spec-list" style="margin-bottom:0;">
          <?php foreach ($specs as $s): ?>
            <span class="spec-tag"><?php echo esc($s); ?></span>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <div class="panel">
      <div class="panel-head">
        <h2>Bed Categories &amp; Availability</h2>
      </div>

      <?php if (empty($cats)): ?>
        <div class="empty-box-inner">
          <p style="margin-bottom:0;">No bed categories set up yet for this hospital.</p>
        </div>
      <?php else: ?>
        <div class="table-wrap">
          <table class="booking-table">
            <thead>
              <tr>
                <th>Category</th>
                <th>Total Beds</th>
                <th>Available</th>
                <th>Occupied</th>
                <th class="text-right">Action</th>
              </tr>
            </thead>
            <tbody>
            <?php foreach ($cats as $c):
              $avail = available_count($c['id']);
              $occ = occupied_count($c['id']);
            ?>
              <tr>
                <td class="cell-strong"><?php echo esc($c['name']); ?></td>
                <td class="cell-soft"><?php echo (int)$c['total']; ?></td>
                <td class="cell-avail"><?php echo $avail; ?> open</td>
                <td class="cell-danger"><?php echo $occ; ?></td>
                <td class="text-right">
                  <?php if ($avail > 0): ?>
                    <a class="btn btn-primary btn-sm" href="<?php echo BASE_URL; ?>/users/book-bed.php?hospital_id=<?php echo $h['id']; ?>&category_id=<?php echo $c['id']; ?>">Book now</a>
                  <?php else: ?>
                    <span class="tag-full">Full</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
<?php include __DIR__ . '/../includes/patient-foot.php'; ?>
