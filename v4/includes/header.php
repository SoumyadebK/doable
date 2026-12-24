<?php

/** Shared public header. */
require_once __DIR__ . '/functions.php';
$content = $content ?? get_content();
$page = $page ?? '';
$on_home = $on_home ?? ($page === 'home');
$page_title = $page_title ?? (SITE_NAME . ' — Run Your Business Effortlessly');
$base = base_path();
function nav_anchor(bool $onHome, string $base, string $anchor): string
{
    return $onHome ? '#' . $anchor : $base . '/index.php#' . $anchor;
}
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($page_title) ?></title>
    <meta name="description" content="<?= e($content['general']['footerTagline']) ?>">
    <link rel="icon" href="v4/assets/images/doable-logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Inter+Tight:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <?php include __DIR__ . '/tw-config.php'; ?>
    <link rel="stylesheet" href="v4/assets/css/styles.css?v=4">
</head>

<body class="public-site bg-white font-sans text-ink antialiased">
    <a class="skip-link" href="#main-content">Skip to content</a>
    <header id="site-nav" class="site-header">
        <nav class="nav-wrap" aria-label="Main navigation">
            <a href="index.php" aria-label="DOable home"><img src="v4/assets/images/doable-logo.png" alt="DOable" class="nav-logo"></a>
            <div class="desktop-nav">
                <?php foreach (['features' => 'Features', 'industries' => 'Industries', 'pricing' => 'Pricing', 'contact' => 'Contact'] as $anchor => $label): ?>
                    <a href="<?= nav_anchor($on_home, $base, $anchor) ?>"><?= e($label) ?></a>
                <?php endforeach; ?>
                <a href="blog.php" <?= $page === 'blog' ? 'aria-current="page"' : '' ?>>Blog</a>
            </div>
            <a class="nav-login" href="login.php">Login</a>
            <a class="btn-premium nav-cta" href="https://calendly.com/robert-doable/30min">Schedule a Walkthrough</a>
            <button id="menu-toggle" class="menu-toggle" type="button" aria-expanded="false" aria-controls="mobile-menu" aria-label="Open menu"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M4 6h16M4 12h16M4 18h16" />
                </svg></button>
        </nav>
        <nav id="mobile-menu" class="mobile-menu" aria-label="Mobile navigation" hidden>
            <?php foreach (['features' => 'Features', 'industries' => 'Industries', 'pricing' => 'Pricing', 'contact' => 'Contact'] as $anchor => $label): ?><a href="<?= nav_anchor($on_home, $base, $anchor) ?>"><?= e($label) ?></a><?php endforeach; ?>
            <a href="blog.php">Blog</a><a class="btn-premium" href="https://calendly.com/robert-doable/30min">Schedule a Walkthrough</a>
        </nav>
    </header>
    <main id="main-content">