<?php
require_once __DIR__ . '/config.php';
$page        = 'services';
$title       = 'Our Services — MarkeBran | Digital Marketing, Branding, SEO & Websites';
$description = 'Explore MarkeBran digital marketing services, from branding and websites to SEO, campaigns and lead generation.';
$keywords    = 'digital marketing services Trichy, performance marketing, branding and brand strategy, website development, social media marketing, SEO services, lead generation, marketing consultancy';

$services = [
    ['bullhorn', 'pink', 'Performance Marketing', 'Data-driven ad campaigns that attract the right audience, generate quality leads and improve sales.'],
    ['crown', 'orange', 'Branding & Brand Strategy', 'Build a distinctive identity with thoughtful positioning, visual direction and messaging.'],
    ['display', 'pink', 'Website Development', 'Modern, responsive websites designed to build trust and turn visitors into customers.'],
    ['mobile-screen-button', 'orange', 'Social Media Marketing', 'Grow your community with consistent content, platform-specific campaigns and engaging creative.'],
    ['magnifying-glass', 'pink', 'SEO (Search Engine Optimization)', 'Improve search visibility with on-page, technical and content-focused SEO.'],
    ['file-lines', 'orange', 'Content & Creative', 'Clear copy, engaging visuals and creative assets built to capture attention and encourage action.'],
    ['cart-shopping', 'orange', 'E-commerce Marketing', 'Reach more shoppers with targeted campaigns, product-focused creative and conversion improvements.'],
    ['chart-simple', 'pink', 'Lead Generation', 'Attract relevant prospects with focused campaigns and landing pages built around your goals.'],
    ['comments', 'orange', 'Marketing Consultancy', 'Get strategic guidance, campaign reviews and a clearer plan for sustainable growth.'],
];

$steps = [
    ['fa-solid fa-comments', 'pink-bg', 'Understand', 'We learn about your business, goals and target audience.'],
    ['fa-regular fa-lightbulb', 'orange-bg', 'Strategize', 'We create a tailored strategy for the right channels.'],
    ['fa-solid fa-gear', 'pink-bg', 'Execute', 'Our team brings the plan to life through focused campaigns.'],
    ['fa-solid fa-chart-column', 'orange-bg', 'Grow', 'We measure performance, optimize and keep improving.'],
];

require_once __DIR__ . '/includes/header.php';
?>

<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">

<section class="mb-hero overflow-hidden">
    <div class="container-fluid pt-4 ps-lg-4">
        <div class="row g-0 align-items-center">
            <div class="col-lg-5 px-2 py-3">
                <div class="eyebrow">OUR SERVICES</div>
                <h1 class="title-xl mb-3">End-to-End<br><span class="text-gradient">Digital Growth</span><br>Solutions.</h1>
                <p class="mb-text">From brand strategy to performance marketing, we offer complete digital solutions to help businesses get noticed, generate leads and grow faster.</p>
                <a href="contact.php" class="btn btn-gradient">Get a Free Consultation <i class="fa-solid fa-arrow-right ms-2"></i></a>
            </div>
            <div class="col-lg-7"><img src="assets/images/services-hero.png" alt="Digital growth solutions" class="img-fluid w-100"></div>
        </div>
    </div>
</section>

<section class="bg-white pt-4 pb-5" id="services">
    <div class="container">
        <div class="section-heading text-center mb-4">
            <div class="eyebrow">WHAT WE DO</div>
            <div class="title-xl text-navy mb-2 d-lg-none">Our Digital<br><span class="text-gradient">Marketing<br>Services</span></div>
            <h2 class="d-none d-lg-block">Our Digital <span>Marketing Services</span></h2>
            <p>Strategic. Creative. Performance-driven. Everything your business needs to grow online.</p>
        </div>
        <div class="row g-3">
            <?php foreach ($services as [$icon, $color, $name, $text]): ?>
                <div class="col-md-6 col-lg-4">
                    <article class="service-card card flex-row align-items-start gap-3 h-100 p-3 rounded-4 border-light-subtle shadow-sm position-relative">
                        <span class="icon-circle d-inline-flex d-lg-none flex-shrink-0 align-items-center justify-content-center rounded-circle mb-<?= $color ?>"><i class="fa-solid fa-<?= $icon ?>"></i></span>
                        <span class="mb-circle d-none d-lg-inline-flex mb-<?= $color ?>"><i class="fa-solid fa-<?= $icon ?>"></i></span>
                        <div class="d-flex flex-column flex-grow-1 h-100">
                            <div class="small fw-bolder mb-1 d-lg-none"><?= e($name) ?></div>
                            <p class="fs-xs text-secondary mb-1 d-lg-none"><?= e($text) ?></p>
                            <h5 class="fw-bolder mb-2 d-none d-lg-block"><?= e($name) ?></h5>
                            <p class="text-secondary mb-1 d-none d-lg-block"><?= e($text) ?></p>
                            <a href="contact.php" class="stretched-link align-self-end mt-auto fs-4 text-danger" aria-label="Ask about <?= e($name) ?>"><i class="bi bi-arrow-right-circle"></i></a>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="process-section bg-soft position-relative overflow-hidden py-5">
    <div class="container position-relative">
        <div class="section-heading text-center mb-4">
            <div class="eyebrow">OUR PROCESS</div>
            <div class="title-xl text-navy mb-2 d-lg-none">A Simple<br>Process.<br><span class="text-gradient">Real<br>Results.</span></div>
            <h2 class="d-none d-lg-block">A Simple Process. <span>Real Results.</span></h2>
            <p>We follow a clear process to build a marketing approach around your goals.</p>
        </div>
        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-4 g-4">
            <?php foreach ($steps as $i => [$icon, $bg, $name, $text]): ?>
                <div class="col d-flex align-items-center gap-2">
                    <span class="mb-circle-sm text-white <?= $bg ?>"><i class="<?= $icon ?>"></i></span>
                    <div class="flex-grow-1">
                        <small class="fw-bolder text-secondary">STEP 0<?= $i + 1 ?></small>
                        <h6 class="fw-bolder mb-1"><?= e($name) ?></h6>
                        <p class="small text-secondary mb-0"><?= e($text) ?></p>
                    </div>
                    <?php if ($i < count($steps) - 1): ?><i class="fa-solid fa-arrow-right text-danger d-none d-lg-block"></i><?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php
require_once __DIR__ . '/includes/cta.php';
require_once __DIR__ . '/includes/footer.php';
?>