<?php
$page        = 'gallery';
$title       = 'Our Work — MarkeBran | Creative Marketing Designs & Campaigns';
$description = 'Explore MarkeBran’s gallery of social media posts, ad creatives, branding, print designs and campaigns crafted to help brands stand out and drive real results.';
$keywords    = 'MarkeBran gallery, social media designs, ad creatives, branding portfolio, print design, marketing campaigns, creative agency Trichy';

// Filter tabs (key => label)
$filters = [
    'all'      => 'All Work',
    'social'   => 'Social Media',
    'ads'      => 'Ad Creatives',
    'branding' => 'Branding',
    'print'    => 'Print Design',
    'campaign' => 'Campaigns',
];

// Label shown on hover for each category
$tags = [
    'social'   => 'Social Media',
    'ads'      => 'Ad Creative',
    'branding' => 'Branding',
    'print'    => 'Print Design',
    'campaign' => 'Campaign',
];

// [image file, short name, full title, category] - same order as the "All Work" tab
$works = [
    ['tastybite-food.png',            'TastyBite',     'TastyBite — Food Campaign',     'social'],
    ['fitzone-fitness.png',           'Fitzone',       'Fitzone — Fitness Campaign',    'ads'],
    ['skyline-realestate.png',        'Skyline',       'Skyline — Real Estate',         'branding'],
    ['wanderly-travel.png',           'Wanderly',      'Wanderly — Travel Campaign',    'campaign'],
    ['glownest-beauty.png',           'GlowNest',      'GlowNest — Beauty Campaign',    'social'],
    ['burgerhub-food.png',            'BurgerHub',     'BurgerHub — Product Ad',        'ads'],
    ['brightacademy-education.png',   'BrightAcademy', 'BrightAcademy — Education',     'campaign'],
    ['urbanstyle-fashion.png',        'UrbanStyle',    'UrbanStyle — Fashion',          'branding'],
    ['smileright-dental.png',         'SmileRight',    'SmileRight — Dental Clinic',    'social'],
    ['homecraft-interiors.png',       'HomeCraft',     'HomeCraft — Interiors',         'print'],
    ['drivex-automotive.png',         'DriveX',        'DriveX — Automotive Ad',        'ads'],
    ['brewco-coffee.png',             'Brew & Co.',    'Brew & Co. — Coffee House',     'print'],
];

// Content for includes/cta.php
$ctaLabel  = "Let's Create Together";
$ctaTitle  = 'Need Stunning Designs <span class="text-gradient">for Your Brand?</span>';
$ctaText   = 'Get custom marketing designs that capture attention, build your brand and drive real results.';
$ctaStrengths = [
    'fa-regular fa-gem'        => 'Creative<br>Excellence',
    'fa-solid fa-users'        => 'Experienced<br>Team',
    'fa-solid fa-chart-column' => 'Result-Oriented<br>Designs',
    'fa-solid fa-headset'      => 'Ongoing<br>Support',
];

$imgDir = 'assets/images/';

require_once __DIR__ . '/includes/header.php';
?>

<!-- ===== Hero ===== -->
<section class="mb-hero">
    <div class="mb-hero-grid">
        <div>
            <p class="mb-label">Our Work</p>
            <h1 class="mb-h1 gl-hero-title text-navy">Creative Designs<br>That Drive<br><span class="text-gradient">Real Results.</span></h1>
            <p class="mb-intro">Explore a collection of marketing designs crafted for brands, businesses and campaigns that make an impact.</p>
            <a href="#gallery" class="btn btn-brand mb-btn">Explore Our Work <i class="bi bi-arrow-right ms-2"></i></a>
        </div>
        <img src="<?= $imgDir ?>gallery-hero.png" alt="Creative designs that drive real results" class="img-fluid w-100">
    </div>
</section>

<!-- ===== Gallery ===== -->
<section id="gallery" class="mb-light py-4 py-lg-5">
    <div class="container">
        <div class="row align-items-end g-2 g-lg-4 mb-3 mb-lg-4">
            <div class="col-lg-8">
                <p class="mb-label">A Selection of Our Work</p>
                <h2 class="mb-h2-lg text-navy mb-0">Ideas Made <span class="text-gradient">Visual.</span></h2>
            </div>
            <div class="col-lg-4">
                <p class="mb-0 text-secondary small">From scroll-stopping social posts to campaign-ready creatives, explore the visual stories we build for brands.</p>
            </div>
        </div>

        <!-- Filter tabs -->
        <div class="gl-filter mb-3 mb-lg-4" role="group" aria-label="Filter gallery by design category">
            <?php foreach ($filters as $key => $label): ?>
                <button type="button" class="gl-pill<?= $key === 'all' ? ' active' : '' ?>" data-filter="<?= $key ?>" aria-pressed="<?= $key === 'all' ? 'true' : 'false' ?>"><?= htmlspecialchars($label) ?></button>
            <?php endforeach; ?>
        </div>

        <!-- Cards -->
        <div class="row row-cols-2 row-cols-lg-4 g-2 g-sm-3" id="glGrid">
            <?php foreach ($works as [$file, $name, $workTitle, $cat]): ?>
                <div class="col gl-item" data-category="<?= $cat ?>">
                    <button type="button" class="gl-card"
                            data-src="<?= $imgDir . $file ?>"
                            data-title="<?= htmlspecialchars($workTitle) ?>"
                            aria-label="View <?= htmlspecialchars($workTitle) ?> at full size">
                        <img src="<?= $imgDir . $file ?>" alt="<?= htmlspecialchars($workTitle) ?>" loading="lazy">
                        <span class="gl-overlay">
                            <span>
                                <span class="gl-tag"><?= $tags[$cat] ?></span>
                                <span class="gl-name"><?= htmlspecialchars($name) ?></span>
                            </span>
                            <span class="gl-expand"><i class="bi bi-arrows-angle-expand"></i></span>
                        </span>
                    </button>
                </div>
            <?php endforeach; ?>
        </div>

        <p class="gl-hint text-center mt-3 mb-0"><i class="bi bi-hand-index me-1"></i>Select any design to view it at full size.</p>
    </div>
</section>

<?php require_once __DIR__ . '/includes/cta.php'; ?>

<!-- ===== Full-size poster modal ===== -->
<div class="modal fade gl-modal" id="glModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content">
            <div class="gl-modal-wrap">
                <button type="button" class="btn-close gl-modal-close" data-bs-dismiss="modal" aria-label="Close poster preview"></button>
                <img src="" alt="" class="gl-modal-img" id="glModalImg">
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var pills = document.querySelectorAll('.gl-pill');
    var items = document.querySelectorAll('.gl-item');

    // Filter
    pills.forEach(function (pill) {
        pill.addEventListener('click', function () {
            var filter = pill.getAttribute('data-filter');

            pills.forEach(function (p) {
                p.classList.toggle('active', p === pill);
                p.setAttribute('aria-pressed', p === pill ? 'true' : 'false');
            });

            items.forEach(function (item) {
                var show = filter === 'all' || item.getAttribute('data-category') === filter;
                item.classList.toggle('d-none', !show);

                if (show) {
                    // restart the fade-in animation
                    item.style.animation = 'none';
                    void item.offsetWidth;
                    item.style.animation = '';
                }
            });
        });
    });

    // Lightbox
    var modalEl = document.getElementById('glModal');
    var modalImg = document.getElementById('glModalImg');

    document.querySelectorAll('.gl-card').forEach(function (card) {
        card.addEventListener('click', function () {
            modalImg.src = card.getAttribute('data-src');
            modalImg.alt = card.getAttribute('data-title');
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        });
    });

    modalEl.addEventListener('hidden.bs.modal', function () {
        modalImg.src = '';
        modalImg.alt = '';
    });
});
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
?>