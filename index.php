<?php
require_once __DIR__ . '/config/functions.php';

if (is_logged_in()) {
    $dashboardFor = [
        'user' => '/users/dashboard.php',
        'hospital' => '/admin/dashboard.php',
        'super' => '/super-admin/dashboard.php',
    ];
    redirect($dashboardFor[current_role()] ?? '/index.php');
}

$sql = "SELECT h.*,
               COUNT(b.id) AS total_beds,
               COALESCE(SUM(CASE WHEN b.status = 'available' THEN 1 ELSE 0 END), 0) AS available_beds,
               (SELECT COUNT(*) FROM bookings bk WHERE bk.hospital_id = h.id AND bk.status = 'pending') AS pending_beds
        FROM hospitals h
        LEFT JOIN beds b ON h.id = b.hospital_id
        WHERE h.status = 'approved'
        GROUP BY h.id
        ORDER BY available_beds DESC, h.name ASC";

$hospitals = $pdo->query($sql)->fetchAll();

$total_hospitals = count($hospitals);
$total_beds = 0;
$available_beds = 0;
$pending_beds = 0;
$citiesSet = [];

foreach ($hospitals as $h) {
    $total_beds += (int)$h['total_beds'];
    $available_beds += (int)$h['available_beds'];
    $pending_beds += (int)$h['pending_beds'];
    $city = trim((string)($h['city'] ?? ''));
    if ($city !== '') {
        $citiesSet[$city] = true;
    }
}

$citiesList = array_keys($citiesSet);
sort($citiesList, SORT_NATURAL | SORT_FLAG_CASE);
$total_cities = count($citiesList);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BedTrack - Find Available Hospital Beds</title>
    <link rel="stylesheet" href="<?php echo asset_url('/assets/css/home.css'); ?>">
</head>
<body>

<nav class="navbar">
    <div class="nav-container">
        <a href="<?php echo BASE_URL; ?>/index.php" class="logo">
            Bed<span>Track</span>
        </a>

        <div class="nav-links" id="navLinks">
            <a href="<?php echo BASE_URL; ?>/index.php">Home</a>
            <a href="#hospitals">Hospitals</a>
            <a href="#about">About</a>
            <a href="<?php echo BASE_URL; ?>/auth/login.php">Login</a>
            <a href="<?php echo BASE_URL; ?>/auth/signup.php">Register</a>
        </div>

        <button type="button" class="nav-toggle" aria-label="Toggle menu" onclick="document.getElementById('navLinks').classList.toggle('active')">&#9776;</button>
    </div>
</nav>

<section class="hero">
    <div class="hero-container">
        <div class="hero-left">
            <h1>Find Available <span>Hospital Beds</span> Instantly</h1>
            <p>
                Search available beds by city, specialty, or hospital type and submit a booking request before heading out.
            </p>
            <div class="hero-buttons">
                <a href="#hospitals" class="btn-primary">Find a Bed Now &rarr;</a>
                <a href="<?php echo BASE_URL; ?>/auth/signup.php" class="btn-secondary">
                    Register as Hospital / Patient
                </a>
            </div>
            <div class="hero-trust">
                <span>&#10003; Verified Hospitals</span>
                <span>&#10003; Free for Patients</span>
            </div>
        </div>

        <div class="hero-right">
            <div class="overview-card">
                <div class="overview-header">
                    <h4>System Overview</h4>
                </div>
                <div class="overview-stats">
                    <div class="stat">
                        <h3><?php echo $total_beds; ?></h3>
                        <p>Total Beds</p>
                    </div>
                    <div class="stat">
                        <h3 class="green"><?php echo $available_beds; ?></h3>
                        <p>Available</p>
                    </div>
                    <div class="stat">
                        <h3 class="orange"><?php echo $pending_beds; ?></h3>
                        <p>Pending</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="stats-bar">
    <div class="stat-item">
        <div>
            <h4><?php echo $total_hospitals; ?></h4>
            <p>Partner Hospitals</p>
        </div>
    </div>
    <div class="stat-item">
        <div>
            <h4><?php echo $total_beds; ?></h4>
            <p>Total Beds Tracked</p>
        </div>
    </div>
    <div class="stat-item">
        <div>
            <h4><?php echo $available_beds; ?></h4>
            <p>Beds Available Now</p>
        </div>
    </div>
    <div class="stat-item">
        <div>
            <h4><?php echo $total_cities; ?></h4>
            <p>Cities Covered</p>
        </div>
    </div>
</div>

<section class="directory" id="hospitals">
    <div class="directory-container">
        <div class="section-header">
            <span class="section-label">Hospital Directory</span>
            <h2>Find Hospitals Near You</h2>
            <p>Browse approved hospitals, filter by city or type, and check live bed counts.</p>
        </div>

        <form class="search-bar" id="hospitalSearchForm" onsubmit="return false;">
            <input type="text" id="searchInput" placeholder="Search hospital, city, or specialty..." autocomplete="off">
            <select id="citySelect">
                <option value="">All Cities</option>
                <?php foreach ($citiesList as $c): ?>
                    <option value="<?php echo esc(strtolower($c)); ?>"><?php echo esc($c); ?></option>
                <?php endforeach; ?>
            </select>
            <select id="typeSelect">
                <option value="">All Types</option>
                <option value="general">General</option>
                <option value="multi-specialty">Multi-specialty</option>
                <option value="specialty">Specialty</option>
                <option value="community">Community</option>
            </select>
            <button type="button" id="searchBtn">Search</button>
            <button type="button" id="clearSearchBtn" style="display:none;background:#e2e8f0;color:#475569;padding:12px 18px;border:none;border-radius:10px;font-size:14px;font-weight:600;cursor:pointer;">Clear</button>
        </form>

        <div class="hospital-grid" id="hospitalGrid">
            <?php foreach ($hospitals as $h): ?>
                <?php
                $total = (int)$h['total_beds'];
                $available = (int)$h['available_beds'];
                $pending = (int)$h['pending_beds'];
                $availabilityPercent = $total > 0 ? min(100, round(($available / $total) * 100)) : 0;
                $homeImage = hospital_cover_photo((int)$h['id'], $h['cover_photo'] ?? '') ?: DEFAULT_HOSPITAL_COVER;
                ?>
                <div class="hospital-card"
                     data-name="<?php echo esc(strtolower($h['name'] ?? '')); ?>"
                     data-city="<?php echo esc(strtolower($h['city'] ?? '')); ?>"
                     data-type="<?php echo esc(strtolower($h['type'] ?? '')); ?>"
                     data-specs="<?php echo esc(strtolower($h['specializations'] ?? '')); ?>">
                    <div class="card-image">
                        <img src="<?php echo esc($homeImage); ?>" alt="<?php echo esc($h['name'] ?? 'Hospital'); ?> cover photo">
                        <div class="card-badges">
                            <span class="badge-type"><?php echo esc($h['type'] ?? 'Hospital'); ?></span>
                            <?php if ($available > 0): ?>
                                <span class="badge-status available">Available</span>
                            <?php else: ?>
                                <span class="badge-status full">Full</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="card-body">
                        <div class="card-row">
                            <h3><?php echo esc($h['name'] ?? 'Hospital'); ?></h3>
                        </div>
                        <p class="location"><?php echo esc($h['city'] ?: '—'); ?></p>
                        <p class="specialty"><?php echo esc($h['specializations'] ?: 'General Care'); ?></p>

                        <div class="bed-stats">
                            <div class="bed-box">
                                <h5><?php echo $total; ?></h5>
                                <p>Total</p>
                            </div>
                            <div class="bed-box">
                                <h5 class="green"><?php echo $available; ?></h5>
                                <p>Free</p>
                            </div>
                            <div class="bed-box">
                                <h5 class="orange"><?php echo $pending; ?></h5>
                                <p>Pending</p>
                            </div>
                        </div>

                        <div class="progress-bar">
                            <div class="progress-fill" style="width:<?php echo $availabilityPercent; ?>%;"></div>
                        </div>

                        <a href="<?php echo BASE_URL; ?>/users/book-bed.php?hospital_id=<?php echo (int)$h['id']; ?>" class="btn-book">
                            Book a Bed
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>

            <div id="noHospitalsMsg" style="display:<?php echo empty($hospitals) ? 'block' : 'none'; ?>;grid-column:1/-1;text-align:center;padding:60px 20px;color:#64748b;">
                <p style="font-size:16px;margin-bottom:8px;">No hospitals found matching your search criteria.</p>
                <button type="button" id="resetFiltersLink" style="background:none;border:none;color:#06b6d4;font-weight:600;cursor:pointer;font-size:14px;text-decoration:underline;">View all hospitals</button>
            </div>
        </div>
    </div>
</section>

<section class="about" id="about">
    <div class="about-container">
        <div class="about-left">
            <span class="about-label">About BedTrack</span>
            <h2>Find open beds faster<br><span>without calling around.</span></h2>
            <p>
                BedTrack lets patients and families check live bed counts across verified hospitals in one place instead of calling them one by one during an emergency.
            </p>
            <p>
                Hospitals keep their bed categories and availability up to date, and patients can request a bed directly from their browser.
            </p>
            <div class="about-features">
                <div>&#10003; Free for patients</div>
                <div>&#10003; Verified hospital partners</div>
                <div>&#10003; Live bed counts</div>
                <div>&#10003; Simple booking requests</div>
            </div>
        </div>

        <div class="about-right">
            <img src="<?php echo BASE_URL; ?>/assets/images/about-bedtrack.svg" alt="Hospital bed availability overview">
        </div>
    </div>
</section>

<section class="cta">
    <div class="cta-container">
        <h2>Register Your Hospital on BedTrack</h2>
        <p>Join <?php echo $total_hospitals; ?> hospitals sharing live bed availability with patients.</p>
        <div class="cta-buttons">
            <a href="<?php echo BASE_URL; ?>/auth/signup.php?role=hospital" class="btn-cta-white">Register as Hospital &rarr;</a>
            <a href="<?php echo BASE_URL; ?>/auth/login.php?role=hospital" class="btn-cta-outline">
                Already have an account? Login
            </a>
        </div>
    </div>
</section>

<footer class="footer">
    <div class="footer-container">
        <div class="footer-top">
            <div class="footer-brand">
                <h3>Bed<span>Track</span></h3>
                <p>Real-time hospital bed availability and booking system.</p>
            </div>
            <div class="footer-col">
                <h4>Platform</h4>
                <a href="#hospitals">Hospitals</a>
                <a href="#about">About</a>
            </div>
            <div class="footer-col">
                <h4>Account</h4>
                <a href="<?php echo BASE_URL; ?>/auth/login.php">Login</a>
                <a href="<?php echo BASE_URL; ?>/auth/signup.php?role=user">Patient Register</a>
                <a href="<?php echo BASE_URL; ?>/auth/signup.php?role=hospital">Hospital Register</a>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; 2026 BedTrack. All rights reserved.</p>
        </div>
    </div>
</footer>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('searchInput');
    const citySelect = document.getElementById('citySelect');
    const typeSelect = document.getElementById('typeSelect');
    const clearBtn = document.getElementById('clearSearchBtn');
    const searchBtn = document.getElementById('searchBtn');
    const resetLink = document.getElementById('resetFiltersLink');
    const cards = document.querySelectorAll('#hospitalGrid .hospital-card');
    const noResultsMsg = document.getElementById('noHospitalsMsg');

    function filterHospitals() {
        const query = searchInput.value.trim().toLowerCase();
        const city = citySelect.value.trim().toLowerCase();
        const type = typeSelect.value.trim().toLowerCase();
        const hasFilters = query !== '' || city !== '' || type !== '';
        let visibleCount = 0;

        cards.forEach(function (card) {
            const name = card.dataset.name || '';
            const cardCity = card.dataset.city || '';
            const cardType = card.dataset.type || '';
            const specs = card.dataset.specs || '';

            const matchQuery = !query || name.includes(query) || cardCity.includes(query) || specs.includes(query);
            const matchCity = !city || cardCity === city;
            const matchType = !type || cardType === type;

            const show = matchQuery && matchCity && matchType;
            card.style.display = show ? '' : 'none';
            if (show) visibleCount++;
        });

        noResultsMsg.style.display = visibleCount === 0 ? 'block' : 'none';
        clearBtn.style.display = hasFilters ? 'inline-block' : 'none';
    }

    function clearAll() {
        searchInput.value = '';
        citySelect.value = '';
        typeSelect.value = '';
        filterHospitals();
    }

    searchInput.addEventListener('input', filterHospitals);
    citySelect.addEventListener('change', filterHospitals);
    typeSelect.addEventListener('change', filterHospitals);
    clearBtn.addEventListener('click', clearAll);
    resetLink.addEventListener('click', clearAll);
    searchBtn.addEventListener('click', function () {
        filterHospitals();
        document.getElementById('hospitals').scrollIntoView({ behavior: 'smooth' });
    });
});
</script>

</body>
</html>
