<?php
if (file_exists(__DIR__.'/track_visitor.php')) {
  require_once __DIR__.'/track_visitor.php';
  try { trackVisitor($db ?? $GLOBALS['db'] ?? null); } catch (Throwable $ex) {}
}

$footerColumns = [
    'Quick Links' => [
        ['Home', 'index.php'],
        ['About Us', 'about.php'],
        ['Services', 'services.php'],
        ['Gallery', 'gallery.php'],
        ['Jobs', 'jobs.php'],
        ['Contact', 'contact.php'],
    ],
    'Our Services' => [
        ['Performance Marketing', 'services.php'],
        ['Branding & Design', 'services.php'],
        ['Website Development', 'services.php'],
        ['Social Media Marketing', 'services.php'],
        ['SEO', 'services.php'],
        ['Content & Creative', 'services.php'],
        ['E-commerce Marketing', 'services.php'],
    ],
    'Resources' => [
        ['Case Studies', 'index.php'],
        ['Client Testimonials', 'index.php'],
        ['Industries We Serve', 'index.php'],
        ['Marketing Insights', 'index.php'],
        ['FAQ', 'index.php'],
    ],
];

$socialLinks = [
    'facebook'  => 'index.php',
    'instagram' => 'index.php',
    'twitter-x' => 'index.php',
    'linkedin'  => 'index.php',
    'youtube'   => 'index.php',
];

$legalLinks = [
    ['Privacy Policy', 'index.php'],
    ['Terms of Service', 'index.php'],
    ['Sitemap', 'index.php'],
];

$currentFile = basename($_SERVER['SCRIPT_NAME']);
?>
</main>

<footer class="site-footer bg-navy text-white pt-4 position-relative overflow-hidden">
    <div class="container position-relative z-1">

        <!-- CTA -->
        <div class="bg-brand rounded-4 p-4 mb-4">
            <div class="row g-3 align-items-center text-center text-lg-start">
                <div class="col-12 col-lg-auto">
                    <p class="small fw-bold text-uppercase mb-1">Let's Grow Together</p>
                    <h2 class="cta-title h4 fw-bold mb-0">Ready to <span class="text-warning">Grow</span> Your Business?</h2>
                </div>
                <div class="col-12 col-lg">
                    <p class="cta-divider small mb-0 ps-lg-3">Get a free consultation and discover how MarkeBran can help you attract more customers, increase sales and build a stronger brand.</p>
                </div>
                <div class="col-12 col-lg-auto">
                    <a href="<?= $root ?>contact.php" class="btn btn-light btn-sm rounded-pill fw-bold px-3 py-2">Get a Free Consultation <i class="bi bi-arrow-right ms-2"></i></a>
                </div>
            </div>
        </div>

        <!-- Columns -->
        <div class="row g-4">
            <div class="col-12 col-lg-3 text-center text-lg-start">
                <a href="<?= $root ?>index.php" class="d-inline-block mb-3">
                    <img src="<?= $root ?>assets/images/footer.png?v=<?= filemtime(__DIR__ . '/../assets/images/footer.png') ?>" alt="<?= e($siteName) ?>" class="img-fluid" width="210">
                </a>
                <p class="small text-white-50">We help businesses build strong brands, generate leads and grow through data-driven digital marketing solutions.</p>
                <div class="d-flex justify-content-center justify-content-lg-start gap-2">
                    <?php foreach ($socialLinks as $icon => $url): ?>
                        <a href="<?= $root . e($url) ?>" class="social-icon d-inline-flex align-items-center justify-content-center rounded-circle text-white text-decoration-none small" aria-label="<?= e($icon) ?>">
                            <i class="bi bi-<?= e($icon) ?>"></i>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <?php foreach ($footerColumns as $heading => $links): ?>
                <div class="col-6 col-lg-2">
                    <h6 class="small fw-bold text-uppercase mb-3"><?= e($heading) ?></h6>
                    <ul class="list-unstyled small d-grid gap-1 mb-0">
                        <?php foreach ($links as [$label, $link]): ?>
                            <li>
                                <a class="footer-link text-decoration-none <?= ($heading !== 'Resources' && $link === $currentFile) ? 'active' : '' ?>" href="<?= $root . $link ?>"><?= e($label) ?></a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endforeach; ?>

            <div class="col-12 col-lg-3">
                <h6 class="small fw-bold text-uppercase mb-3">Get In Touch</h6>
                <ul class="list-unstyled small d-grid gap-2 mb-0">
                    <li class="d-flex gap-2">
                        <i class="bi bi-telephone-fill text-orange"></i>
                        <a class="footer-link text-decoration-none" href="tel:+918220822367">+91 822 0 822 367</a>
                    </li>
                    <li class="d-flex gap-2">
                        <i class="bi bi-envelope text-orange"></i>
                        <a class="footer-link text-decoration-none text-break" href="mailto:collab@markebran.com">collab@markebran.com</a>
                    </li>
                    <li class="d-flex gap-2">
                        <i class="bi bi-geo-alt-fill text-orange"></i>
                        <span class="text-white-50">#6/3985, THIRU Complex, Anandh Nagar, No 1 Tolgate, Trichy - 621 216</span>
                    </li>
                </ul>
            </div>
        </div>

        <!-- Bottom -->
        <hr class="border-secondary mt-4 mb-3">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 pb-4 small">
            <span class="text-white-50">&copy; <?= date('Y') ?> <?= e($siteName) ?>. All rights reserved.</span>
            <div class="d-flex flex-wrap justify-content-center gap-3">
                <?php foreach ($legalLinks as [$label, $link]): ?>
                    <a class="footer-link text-decoration-none" href="<?= $root . $link ?>"><?= e($label) ?></a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>