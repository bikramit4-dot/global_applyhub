<?php

declare(strict_types=1);

use ApplyHub\Core\Setting;
use ApplyHub\Models\Content;

$company = (string) Setting::get('company_name', 'Apply Hub Educational Network');
$tagline = (string) Setting::get('company_tagline', '');

$logoSetting = (string) Setting::get('company_logo', '');
$logoPath = $logoSetting !== '' && is_file(PUBLIC_PATH . ltrim($logoSetting, '/')) ? $logoSetting : '';
if ($logoPath === '' && is_file(PUBLIC_PATH . 'images/applyhub-logo.svg')) {
    $logoPath = '/images/applyhub-logo.svg';
}
$faviconSetting = (string) Setting::get('favicon', '');
$faviconPath = $faviconSetting !== '' && is_file(PUBLIC_PATH . ltrim($faviconSetting, '/')) ? $faviconSetting : '';
if ($faviconPath !== '') {
    $faviconSize = @getimagesize(PUBLIC_PATH . ltrim($faviconPath, '/'));
    if (is_array($faviconSize) && ($faviconSize[0] ?? 0) > ($faviconSize[1] ?? 1) * 1.4) {
        $faviconPath = '';
    }
}
if ($faviconPath === '' && is_file(PUBLIC_PATH . 'images/applyhub-favicon.svg')) {
    $faviconPath = '/images/applyhub-favicon.svg';
}

$nav = Content::navigation();
$navMain = array_values(array_filter($nav, static fn (array $i): bool => (int) $i['is_cta'] === 0));
$navCtas = array_values(array_filter($nav, static fn (array $i): bool => (int) $i['is_cta'] === 1));
$navCta = $navCtas[0] ?? null;

$footerColumns = Content::footerColumns();
$socials = social_links();

$pageTitle = $pageTitle ?? $company;
$metaDescription = $metaDescription ?? (string) Setting::get('site_seo_description', $tagline);
$canonical = isset($canonical) && $canonical !== null ? absolute_url((string) $canonical) : null;
$ogImage = $ogImage ?? ($logoPath !== '' ? absolute_url($logoPath) : null);
if ($ogImage !== null) {
    $ogImage = absolute_url((string) $ogImage);
}
$robots = $robots ?? 'index,follow';
$currentPath = request_path();

$isActive = static function (string $linkUrl) use ($currentPath): bool {
    $linkUrl = '/' . trim(parse_url($linkUrl, PHP_URL_PATH) ?: '/', '/');
    if ($linkUrl === '/') {
        return $currentPath === '/';
    }
    return $currentPath === $linkUrl || str_starts_with($currentPath, $linkUrl . '/');
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e(mb_substr($metaDescription, 0, 320)) ?>">
    <meta name="robots" content="<?= e($robots) ?>">
    <?php if ($canonical !== null): ?>
        <link rel="canonical" href="<?= e($canonical) ?>">
    <?php endif; ?>
    <?php if ($faviconPath !== ''): ?>
        <link rel="icon" href="<?= e(url($faviconPath) . '?v=' . (string) filemtime(PUBLIC_PATH . ltrim($faviconPath, '/'))) ?>">
    <?php endif; ?>

    <meta property="og:type" content="<?= e($ogType ?? 'website') ?>">
    <meta property="og:site_name" content="<?= e($company) ?>">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:description" content="<?= e(mb_substr($metaDescription, 0, 320)) ?>">
    <?php if ($canonical !== null): ?>
        <meta property="og:url" content="<?= e($canonical) ?>">
    <?php endif; ?>
    <?php if ($ogImage !== null): ?>
        <meta property="og:image" content="<?= e($ogImage) ?>">
    <?php endif; ?>
    <meta name="twitter:card" content="summary_large_image">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Rajdhani:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('/css/style.css')) ?>?v=<?= e((string) filemtime(PUBLIC_PATH . 'css/style.css')) ?>">

    <?php
    $structuredData = [[
        '@context' => 'https://schema.org',
        '@type' => 'EducationalOrganization',
        'name' => $company,
        'url' => absolute_url('/'),
        'description' => (string) Setting::get('site_seo_description', $tagline),
    ]];
    if (trim((string) Setting::get('phone', '')) !== '') {
        $structuredData[0]['telephone'] = (string) Setting::get('phone');
    }
    if (trim((string) Setting::get('email', '')) !== '') {
        $structuredData[0]['email'] = (string) Setting::get('email');
    }
    if (trim((string) Setting::get('address', '')) !== '') {
        $structuredData[0]['address'] = ['@type' => 'PostalAddress', 'streetAddress' => (string) Setting::get('address')];
    }

    if (isset($post) && is_array($post)) {
        $structuredData[] = [
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => mb_substr((string) $post['title'], 0, 110),
            'datePublished' => date('c', strtotime((string) ($post['published_at'] ?? 'now')) ?: time()),
            'dateModified' => date('c', strtotime((string) ($post['updated_at'] ?? 'now')) ?: time()),
            'author' => ['@type' => 'Person', 'name' => (string) ($post['author_name'] ?? $company)],
            'publisher' => ['@type' => 'Organization', 'name' => $company],
            'mainEntityOfPage' => $canonical,
        ];
    }

    if (!empty($breadcrumbs) && is_array($breadcrumbs)) {
        $items = [];
        foreach ($breadcrumbs as $index => $crumb) {
            $items[] = [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => (string) $crumb['label'],
                'item' => !empty($crumb['url']) ? absolute_url((string) $crumb['url']) : ($canonical ?? absolute_url('/')),
            ];
        }
        $structuredData[] = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $items];
    }
    ?>
    <script type="application/ld+json"><?= json_encode($structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
</head>
<body class="<?= e($bodyClass ?? '') ?>">
<a class="skip-link" href="#main">Skip to content</a>

<?php if (Setting::bool('announcement_enabled') && trim((string) Setting::get('announcement_text', '')) !== ''): ?>
    <?php $announcementUrl = trim((string) Setting::get('announcement_url', '')); ?>
    <div class="announcement">
        <div class="container announcement-inner">
            <?php if ($announcementUrl !== ''): ?>
                <a href="<?= e(url($announcementUrl)) ?>"><?= e((string) Setting::get('announcement_text')) ?> <span aria-hidden="true">&rarr;</span></a>
            <?php else: ?>
                <span><?= e((string) Setting::get('announcement_text')) ?></span>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<header class="site-header" id="site-header">
    <div class="container header-inner">
        <a class="brand" href="<?= e(url('/')) ?>" aria-label="<?= e($company) ?> - home">
            <?php if ($logoPath !== ''): ?>
                <img src="<?= e(url($logoPath)) ?>" alt="<?= e($company) ?> logo" width="180" height="48" class="brand-logo">
            <?php else: ?>
                <span class="brand-mark" aria-hidden="true">AH</span>
                <span class="brand-text">
                    <strong><?= e($company) ?></strong>
                    <?php if ($tagline !== ''): ?><small><?= e($tagline) ?></small><?php endif; ?>
                </span>
            <?php endif; ?>
        </a>

        <button class="nav-toggle" id="nav-toggle" aria-expanded="false" aria-controls="primary-nav" aria-label="Open menu">
            <span class="nav-toggle-open"><?= icon('menu', 'icon', 26) ?></span>
            <span class="nav-toggle-close"><?= icon('close', 'icon', 26) ?></span>
        </button>

        <nav class="primary-nav" id="primary-nav" aria-label="Main navigation">
            <ul class="nav-list">
                <?php foreach ($navMain as $item): ?>
                    <li class="nav-item<?= $item['children'] !== [] ? ' has-children' : '' ?>">
                        <a class="nav-link<?= $isActive((string) $item['url']) ? ' is-active' : '' ?>"
                           href="<?= e(url((string) $item['url'])) ?>"
                           <?= $item['target'] === 'blank' ? 'target="_blank" rel="noopener"' : '' ?>
                           <?= $isActive((string) $item['url']) ? 'aria-current="page"' : '' ?>>
                            <?= e((string) $item['label']) ?>
                            <?php if ($item['children'] !== []): ?><?= icon('chevron-down', 'icon nav-caret', 14) ?><?php endif; ?>
                        </a>
                        <?php if ($item['children'] !== []): ?>
                            <ul class="subnav">
                                <?php foreach ($item['children'] as $child): ?>
                                    <li>
                                        <a href="<?= e(url((string) $child['url'])) ?>"
                                           <?= $child['target'] === 'blank' ? 'target="_blank" rel="noopener"' : '' ?>>
                                            <?= e((string) $child['label']) ?>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
            <?php if ($navCta !== null): ?>
                <a class="btn btn-accent nav-cta" href="<?= e(url((string) $navCta['url'])) ?>">
                    <?= e((string) $navCta['label']) ?>
                    <?= icon('arrow-right', 'icon', 18) ?>
                </a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main id="main">
    <?= $content ?>
</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-brand">
            <?php if ($logoPath !== ''): ?>
                <img src="<?= e(url($logoPath)) ?>" alt="<?= e($company) ?>" class="footer-logo" width="160" height="44">
            <?php else: ?>
                <span class="brand-mark" aria-hidden="true">AH</span>
                <strong class="footer-company"><?= e($company) ?></strong>
            <?php endif; ?>
            <p><?= e((string) Setting::get('footer_about', '')) ?></p>

            <?php if ($socials !== []): ?>
                <ul class="social-list">
                    <?php foreach ($socials as $social): ?>
                        <li>
                            <a href="<?= e($social['url']) ?>" target="_blank" rel="noopener"
                               aria-label="<?= e(ucfirst($social['network'])) ?>"><?= icon($social['network'], 'icon', 18) ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <?php foreach ($footerColumns as $column): ?>
            <div class="footer-column">
                <h2 class="footer-heading"><?= e((string) $column['title']) ?></h2>
                <ul class="footer-links">
                    <?php foreach ($column['links'] as $link): ?>
                        <li>
                            <a href="<?= e(url((string) $link['url'])) ?>"
                               <?= $link['target'] === 'blank' ? 'target="_blank" rel="noopener"' : '' ?>>
                                <?= e((string) $link['label']) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endforeach; ?>

        <div class="footer-column footer-contact">
            <h2 class="footer-heading">Get in touch</h2>
            <ul class="footer-contact-list">
                <?php if (trim((string) Setting::get('address', '')) !== ''): ?>
                    <li><?= icon('map-pin', 'icon', 18) ?><span><?= e((string) Setting::get('address')) ?></span></li>
                <?php endif; ?>
                <?php if (trim((string) Setting::get('phone', '')) !== ''): ?>
                    <li><?= icon('phone', 'icon', 18) ?><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', (string) Setting::get('phone')) ?? '') ?>"><?= e((string) Setting::get('phone')) ?></a></li>
                <?php endif; ?>
                <?php if (trim((string) Setting::get('email', '')) !== ''): ?>
                    <li><?= icon('mail', 'icon', 18) ?><a href="mailto:<?= e((string) Setting::get('email')) ?>"><?= e((string) Setting::get('email')) ?></a></li>
                <?php endif; ?>
                <?php if (trim((string) Setting::get('office_hours', '')) !== ''): ?>
                    <li><?= icon('clock', 'icon', 18) ?><span><?= e((string) Setting::get('office_hours')) ?></span></li>
                <?php endif; ?>
            </ul>
            <a class="btn btn-accent footer-cta" href="<?= e(url('/apply')) ?>">Apply Now</a>
        </div>
    </div>

    <div class="footer-bottom">
        <div class="container footer-bottom-inner">
            <p><?= e((string) Setting::get('copyright_text', '© ' . date('Y') . ' ' . $company . '. All rights reserved.')) ?></p>
            <p class="footer-note">Study abroad guidance · Kathmandu, Nepal</p>
        </div>
    </div>
</footer>

<?php if (Setting::bool('cookie_notice')): ?>
    <div class="cookie-notice" id="cookie-notice" hidden>
        <p>We use only essential cookies to keep this website working. By continuing you accept our use of these cookies.</p>
        <button type="button" class="btn btn-sm btn-primary" id="cookie-accept">Got it</button>
    </div>
<?php endif; ?>

<script src="<?= e(asset('/js/main.js')) ?>" defer></script>
</body>
</html>
