<?php
require_once __DIR__ . '/config.php';
$page        = 'home';
$title       = 'MarkeBran — Digital Marketing Agency in Trichy | Performance Marketing & Branding';
$description = 'MarkeBran is a digital marketing agency in Trichy helping local businesses and growing companies build strong brands, generate quality leads and achieve measurable growth.';
$keywords    = 'digital marketing agency Trichy, performance marketing, branding, website development, SEO, social media marketing, lead generation, MarkeBran';

$audiences = [
    'rocket'        => 'Startups',
    'shop'          => 'Local Businesses',
    'building'      => 'SMEs',
    'cart-shopping' => 'E-commerce Brands',
    'users'         => 'Service Providers',
];

$services = [
    ['bullhorn', 'Performance<br>Marketing', 'Get quality leads and sales'],
    ['pen-nib', 'Branding &amp;<br>Design', 'Build a memorable brand identity'],
    ['desktop', 'Website<br>Development', 'Modern, high converting websites'],
    ['users', 'Social Media<br>Marketing', 'Engage and grow your audience'],
    ['magnifying-glass', 'SEO', 'Be found on Google'],
    ['chart-column', 'Content &amp;<br>Creative', 'High quality content that converts'],
];

$features = [
    ['fa-solid fa-chart-column', 'Data Driven<br>Strategies'],
    ['fa-regular fa-lightbulb', 'Creative<br>Storytelling'],
    ['fa-solid fa-bullseye', 'Result Oriented<br>Campaigns'],
    ['fa-regular fa-file-lines', 'Transparent<br>Reporting'],
];

$stats = [
    '500+' => 'Projects Completed',
    '300+' => 'Happy Clients',
    '5+'   => 'Years of Experience',
    '3X'   => 'Average Growth for Clients',
];

// css class, icon, name, type
$clients = [
    ['glitzern', '', 'Glitzern', 'COSMETICS'],
    ['hige', 'shield-heart', 'Hige', 'SURGICALS'],
    ['nachiya', '', 'Nachiya', 'BIRIYANI'],
    ['farm', 'seedling', 'Farm Nexus', 'TECH'],
    ['viswa', '', 'Viswa', 'CLOUD KITCHEN'],
];

$testimonials = [
    ['AK', 'Arun Kumar', 'Retail Business, Trichy', 'MarkeBran helped us get more customers through targeted ads. Our sales have grown significantly.'],
    ['PS', 'Priya S.', 'Beauty & Wellness Brand', 'Professional team with creative ideas. They completely transformed our social media presence.'],
    ['KR', 'Karthik R.', 'Cloud Kitchen, Trichy', 'Great results in a short time. Highly recommend for any business looking to grow online.'],
];

require_once __DIR__ . '/includes/header.php';
?>

<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">

<section class="hero-section">
    <div class="container-fluid hero-grid" style="padding: 30px 0 30px 30px;">
        <div class="hero-copy">
            <div class="eyebrow">DIGITAL MARKETING AGENCY</div>
            <h1>Brands that<br><span>Get Noticed.</span><br>Businesses that<br><span>Grow.</span></h1>
            <p>We help local businesses and growing companies build strong brands, generate quality leads and achieve measurable growth.</p>
            <div class="hero-actions">
                <a class="btn btn-gradient" href="contact.php">Get a Free Consultation <i class="fa-solid fa-arrow-right ms-2"></i></a>
                <a class="btn btn-outline-gradient" href="gallery.php"><i class="fa-solid fa-circle-play me-2"></i> See Our Work</a>
            </div>
        </div>
        <div class="hero-art">
            <img src="assets/images/hero.png" alt="Digital growth partner" class="img-fluid">
        </div>
    </div>
</section>

<section class="trusted-strip">
    <div class="container trusted-inner">
        <div class="trusted-label">TRUSTED BY<br>BUSINESSES ACROSS INDIA</div>
        <?php foreach ($audiences as $icon => $name): ?>
            <div class="trusted-item"><i class="fa-solid fa-<?= $icon ?>"></i> <?= $name ?></div>
        <?php endforeach; ?>
    </div>
</section>

<section class="services-section section-pad">
    <div class="container">
        <div class="section-heading text-center">
            <div class="eyebrow">OUR SERVICES</div>
            <h2>Complete Digital <span>Growth Solutions</span></h2>
            <p>From strategy to execution, we handle everything you need to grow online.</p>
        </div>
        <div class="row g-3 service-row">
            <?php foreach ($services as [$icon, $name, $text]): ?>
                <div class="col-6 col-lg-2">
                    <a class="service-card" href="services.php">
                        <i class="fa-solid fa-<?= $icon ?>"></i>
                        <h3><?= $name ?></h3>
                        <p><?= $text ?></p>
                        <span class="round-arrow">→</span>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="about-section">
    <div class="container-fluid ps-0">
        <div class="row align-items-center g-4">
            <div class="col-lg-6">
                <div class="devices-art">
                    <img src="assets/images/why-markebran.png" alt="Why MarkeBran" class="img-fluid">
                </div>
            </div>
            <div class="col-lg-6 about-copy">
                <div class="eyebrow">WHY MARKEBRAN</div>
                <h2>More Than Marketing.<br>A <span>Growth Partner.</span></h2>
                <p>We combine strategy, creativity and data to deliver real business results — not just likes and clicks.</p>
                <div class="benefits-grid">
                    <?php foreach ($features as $i => [$icon, $name]): ?>
                        <div class="benefit" <?= $i % 2 === 0 ? 'style="border-right: 1px solid #e5e5e5;"' : '' ?>>
                            <span><i class="<?= $icon ?>"></i></span><b><?= $name ?></b>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="stats-strip">
    <div class="container stats-grid">
        <?php foreach ($stats as $number => $label): ?>
            <div><strong><?= $number ?></strong><span><?= $label ?></span></div>
        <?php endforeach; ?>
    </div>
</section>

<section class="client-strip">
    <div class="container client-inner">
        <span class="client-label">SOME OF OUR CLIENTS</span>
        <?php foreach ($clients as [$class, $icon, $name, $type]): ?>
            <span class="client-logo <?= $class ?>">
                <?php if ($icon): ?><i class="fa-solid fa-<?= $icon ?>"></i><?php endif; ?>
                <?= $name ?> <small><?= $type ?></small>
            </span>
        <?php endforeach; ?>
        <span class="client-label">AND MORE</span>
    </div>
</section>

<section class="testimonials-section section-pad">
    <div class="container">
        <div class="section-heading text-center">
            <div class="eyebrow">WHAT OUR CLIENTS SAY</div>
            <h2>Real Businesses. <span>Real Results.</span></h2>
        </div>
        <div class="row g-3">
            <?php foreach ($testimonials as [$initials, $name, $business, $review]): ?>
                <div class="col-md-4">
                    <article class="testimonial-card">
                        <div class="testimonial-avatar <?= $initials === 'PS' ? 'pink' : '' ?>"><?= $initials ?></div>
                        <div>
                            <div class="stars">★★★★★</div>
                            <p>“<?= e($review) ?>”</p>
                            <b><?= e($name) ?></b><small><?= e($business) ?></small>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>