<?php
// Every value below can be set by the page before including this file.
// Pages that set nothing (for example services.php) get the defaults.
$ctaLabel  = $ctaLabel  ?? "Let's Create Impact";
$ctaTitle  = $ctaTitle  ?? 'Ready to <span class="text-gradient">Grow</span><br>Your Business?';
$ctaText   = $ctaText   ?? 'Get a free consultation and discover how MarkeBran can help you attract more customers, increase sales and build a stronger brand.';
$ctaButton = $ctaButton ?? 'Get a Free Consultation';
$ctaLink   = $ctaLink   ?? 'contact.php';

// icon classes => label
$ctaStrengths = $ctaStrengths ?? [
    'fa-regular fa-gem'        => 'Data-Driven<br>Approach',
    'fa-solid fa-users'        => 'Experienced<br>Team',
    'fa-solid fa-chart-column' => 'Result-Oriented<br>Campaigns',
    'fa-solid fa-headset'      => 'Proactive<br>Support',
];
?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

<!-- CTA -->
<section class="bg-navy text-white mb-sec-cta">
    <div class="mb-narrow mb-cta text-start">
        <div>
            <p class="mb-label mb-label-light"><?= $ctaLabel ?></p>
            <h2 class="display-1 fw-bolder lh-1 mb-0 d-lg-none"><?= $ctaTitle ?></h2>
            <h2 class="mb-cta-title mb-0 d-none d-lg-block"><?= $ctaTitle ?></h2>
        </div>
        <p class="small text-white opacity-75 mb-0 d-lg-none"><?= $ctaText ?></p>
        <p class="mb-cta-text mb-0 d-none d-lg-block"><?= $ctaText ?></p>
        <div>
            <a href="<?= $ctaLink ?>" class="btn btn-brand mb-btn"><?= $ctaButton ?> <i class="bi bi-arrow-right ms-2"></i></a>
        </div>
    </div>
</section>

<!-- Strengths -->
<section class="bg-white border-bottom py-4">
    <div class="mb-narrow py-2">
        <div class="mb-strengths row row-cols-2 row-cols-lg-4 g-0 gy-3">
            <?php $i = 0; foreach ($ctaStrengths as $icon => $name): ?>
                <div class="col<?= $i % 2 === 1 ? ' border-start' : '' ?>">
                    <div class="d-flex align-items-center justify-content-center gap-2">
                        <span class="icon-circle d-inline-flex flex-shrink-0 align-items-center justify-content-center rounded-circle bg-light text-navy fs-6"><i class="<?= $icon ?>"></i></span>
                        <span class="fs-xs fw-bold lh-sm text-navy d-lg-none"><?= $name ?></span>
                        <span class="mb-strength text-navy d-none d-lg-block"><?= $name ?></span>
                    </div>
                </div>
            <?php $i++; endforeach; ?>
        </div>
    </div>
</section>