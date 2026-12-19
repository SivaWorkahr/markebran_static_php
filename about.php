<?php
require_once __DIR__ . '/config.php';
$page        = 'about';
$title       = 'About Us — MarkeBran | Digital Growth Partner';
$description = 'Learn about MarkeBran, a team of strategists, creatives and digital experts helping businesses build strong brands, generate leads and achieve measurable growth.';
$keywords    = 'about MarkeBran, digital marketing agency Trichy, branding agency, performance marketing team, digital growth partner';

$stats = [
    ['rocket', 'pink', '150+', 'Happy Clients', 'Businesses that trust us'],
    ['chart-column', 'orange', '300+', 'Projects Delivered', 'Across industries'],
    ['users', 'pink', '5+', 'Years of Experience', 'In digital growth'],
    ['trophy', 'orange', '98%', 'Client Satisfaction', 'Long-term partnerships'],
];

$values = [
    ['fa-solid fa-bullseye', 'pink', 'Results First', 'We focus on real, measurable growth for every client.'],
    ['fa-regular fa-lightbulb', 'orange', 'Creativity in Action', 'Fresh ideas, bold strategies and thoughtful execution.'],
    ['fa-solid fa-users', 'pink', 'Client Success', 'Your goals are our goals. We grow together.'],
    ['fa-solid fa-handshake', 'orange', 'Integrity Always', 'Transparent, honest and long-term partnerships.'],
];

require_once __DIR__ . '/includes/header.php';
?>

<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">

<section class="mb-hero">
    <div class="mb-hero-grid px-3 px-lg-4">
        <div>
            <p class="mb-label">About Us</p>
            <h1 class="mb-h1 text-navy">A Digital<br><span class="text-gradient">Growth <br class="d-none d-lg-block">Partner</span><br>for Ambitious<br>Businesses.</h1>
            <p class="mb-intro">We’re a team of strategists, creatives and digital experts helping businesses build strong brands, generate leads and achieve measurable results.</p>
            <a href="contact.php" class="btn btn-brand mb-btn">Let’s Build Your Growth Story <i class="bi bi-arrow-right ms-2"></i></a>
        </div>
        <img src="assets/images/hero.png" alt="Your growth partner" class="img-fluid w-100">
    </div>
</section>

<section class="mb-hero pb-3">
    <div class="mb-narrow">
        <div class="mb-stats bg-white shadow-sm rounded-4 mx-1 mx-lg-0 p-2 p-lg-3">
            <div class="row row-cols-2 row-cols-lg-4 g-0">
                <?php foreach ($stats as $i => [$icon, $color, $number, $label, $text]): ?>
                    <div class="col">
                        <div class="d-flex align-items-center gap-2 gap-lg-3 h-100 py-2 px-1 px-lg-3">
                            <span class="icon-circle d-inline-flex d-lg-none flex-shrink-0 align-items-center justify-content-center rounded-circle mb-<?= $color ?>"><i class="fa-solid fa-<?= $icon ?>"></i></span>
                            <span class="mb-circle d-none d-lg-inline-flex mb-<?= $color ?>"><i class="fa-solid fa-<?= $icon ?>"></i></span>
                            <div class="lh-sm">
                                <div class="h2 fw-bolder text-navy mb-0"><?= $number ?></div>
                                <div class="fs-xs fw-bold text-navy"><?= $label ?></div>
                                <div class="fs-xs text-secondary"><?= $text ?></div>
                            </div>
                            <?php if ($i % 2 === 0): ?><div class="vr d-lg-none ms-auto"></div><?php endif; ?>
                        </div>
                    </div>
                    <?php if ($i === 1): ?><div class="col col-12 d-lg-none"><hr class="my-1"></div><?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<section class="mb-light mb-sec-story">
    <div class="mb-wrap mb-story px-3">
        <div>
            <p class="mb-label">Our Story</p>
            <h2 class="mb-h2-lg text-navy">From Ideas to<br><span class="text-gradient">Impact.</span></h2>
            <p class="mb-text">MarkeBran was founded with a simple belief — every business, big or small, deserves a powerful online presence. What started as a passion for digital marketing has grown into a full-service agency helping brands build visibility, connect with the right people and achieve real, measurable growth.</p>
            <a href="contact.php" class="btn btn-brand mb-btn">Know More About Us <i class="bi bi-arrow-right ms-2"></i></a>
        </div>
        <div class="mb-story-img">
            <img src="assets/images/about-story.png" alt="MarkeBran team" class="img-fluid w-100">
            <div class="mb-badge d-flex text-navy">
                <span class="mb-pink"><i class="fa-solid fa-heart"></i></span>
                <span>A Team That<br>Cares About<br>Your Success</span>
            </div>
        </div>
    </div>
</section>

<section class="mb-light mb-sec-values">
    <div class="mb-wrap text-center px-3">
        <p class="mb-label">Our Values</p>
        <h2 class="h2 fw-bolder text-navy mb-3 d-lg-none">What Drives Us <span class="text-gradient">Forward</span></h2>
        <h2 class="mb-h2 text-navy mb-3 d-none d-lg-block">What Drives Us <span class="text-gradient">Forward</span></h2>
        <div class="row row-cols-2 row-cols-lg-4 g-3">
            <?php foreach ($values as [$icon, $color, $heading, $text]): ?>
                <div class="col">
                    <div class="card mb-card h-100 border-light-subtle shadow-sm">
                        <span class="mb-circle mb-<?= $color ?> mx-auto"><i class="<?= $icon ?>"></i></span>
                        <h3 class="mb-card-title text-navy"><?= $heading ?></h3>
                        <p class="mb-card-text mb-0"><?= $text ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="mb-light mb-sec-approach">
    <div class="mb-wrap mb-approach px-3">
        <div class="order-lg-2">
            <p class="mb-label">Our Approach</p>
            <h2 class="mb-h2 text-navy">Strategy. <br class="d-lg-none">Creativity.<br>Execution. <br class="d-lg-none"><span class="text-gradient">Results.</span></h2>
            <p class="mb-text">We combine data-driven strategies, creative storytelling and performance-focused execution to deliver campaigns that make an impact. Every project is backed by research, collaboration and a commitment to excellence.</p>
            <a href="services.php" class="btn btn-brand mb-btn">Explore Our Services <i class="bi bi-arrow-right ms-2"></i></a>
        </div>
        <img src="assets/images/about-approach.png" alt="Our approach" class="img-fluid w-100 order-lg-1">
    </div>
</section>

<?php
require_once __DIR__ . '/includes/cta.php';
require_once __DIR__ . '/includes/footer.php';
?>