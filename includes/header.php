<?php
$root        = $root ?? '';
$page        = $page ?? 'home';
$title       = $title ?? 'MarkeBran — Digital Growth Agency';
$description = $description ?? 'MarkeBran helps businesses build strong brands, generate quality leads and grow through data-driven digital marketing.';
$keywords    = $keywords ?? 'digital marketing agency, performance marketing, branding, website development, SEO, Trichy';
$ogImage     = $ogImage ?? 'assets/images/og-image.png';
$ogType      = $ogType ?? 'website';
$robots      = $robots ?? 'index, follow';
$extraCss    = $extraCss ?? '';

$siteName = 'MarkeBran';

$navItems = [
    'home'     => ['Performance Marketing', 'index.php'],
    'about'    => ['About', 'about.php'],
    'services' => ['Services', 'services.php'],
    'gallery'  => ['Gallery', 'gallery.php'],
    'jobs'     => ['Jobs', 'jobs.php'],
    'contact'  => ['Contact', 'contact.php'],
];

// Guarded so it does not clash when config.php is loaded before this file
if (!function_exists('e')) {
    function e($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

// Site URL, canonical URL and absolute OG image URL
$scheme   = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host     = $_SERVER['HTTP_HOST'] ?? 'localhost';
$docRoot  = rtrim(str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
$project  = str_replace('\\', '/', (string) realpath(__DIR__ . '/..'));
$basePath = rtrim(str_replace($docRoot, '', $project), '/');
$siteUrl  = $scheme . '://' . $host . $basePath;

$requestPath = strtok($_SERVER['REQUEST_URI'] ?? '/', '?');
$canonical   = $canonical ?? ($scheme . '://' . $host . $requestPath);

$ogImageUrl = preg_match('#^https?://#i', $ogImage) ? $ogImage : $siteUrl . '/' . ltrim($ogImage, '/');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title><?= e($title) ?></title>
    <meta name="description" content="<?= e($description) ?>">
    <meta name="keywords" content="<?= e($keywords) ?>">
    <meta name="robots" content="<?= e($robots) ?>">
    <link rel="canonical" href="<?= e($canonical) ?>">

    <meta property="og:type" content="<?= e($ogType) ?>">
    <meta property="og:site_name" content="<?= e($siteName) ?>">
    <meta property="og:title" content="<?= e($title) ?>">
    <meta property="og:description" content="<?= e($description) ?>">
    <meta property="og:url" content="<?= e($canonical) ?>">
    <meta property="og:image" content="<?= e($ogImageUrl) ?>">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:locale" content="en_IN">

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= e($title) ?>">
    <meta name="twitter:description" content="<?= e($description) ?>">
    <meta name="twitter:image" content="<?= e($ogImageUrl) ?>">

    <link rel="icon" type="image/png" href="<?= $root ?>assets/images/logo.png">

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= $root ?>assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>" rel="stylesheet">
    <?php if ($extraCss): ?>
        <link href="<?= $root . $extraCss ?>" rel="stylesheet">
    <?php endif; ?>
</head>
<body>

<nav class="navbar navbar-expand-lg bg-white border-bottom sticky-top py-2">
    <div class="container-fluid px-3 px-lg-4">
        <a class="navbar-brand py-0" href="<?= $root ?>index.php">
            <img src="<?= $root ?>assets/images/logo.png?v=<?= filemtime(__DIR__ . '/../assets/images/logo.png') ?>" alt="<?= e($siteName) ?>" class="img-fluid" width="212">
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav mx-auto align-items-center gap-lg-2 py-3 py-lg-0">
                <?php foreach ($navItems as $key => [$label, $link]): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $page === $key ? 'active' : '' ?>" href="<?= $root . $link ?>"><?= e($label) ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <div class="d-grid d-lg-block">
                <a href="<?= $root ?>contact.php" class="btn btn-brand rounded-pill fw-bold px-4 py-2">Let's Talk <i class="bi bi-arrow-right ms-2"></i></a>
            </div>
        </div>
    </div>
</nav>

<main>