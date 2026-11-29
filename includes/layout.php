<?php

declare(strict_types=1);

function nav_current(string $to, string $path): string
{
    if ($to === '/') {
        return $path === '' ? ' aria-current="page"' : '';
    }
    $clean = trim($to, '/');
    if ($path === $clean || str_starts_with($path, $clean . '/')) {
        return ' aria-current="page"';
    }
    return '';
}

function social_icon(string $name): string
{
    return match ($name) {
        'Instagram' => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="4" width="16" height="16" rx="4.5" fill="none" stroke="currentColor" stroke-width="1.7"/><circle cx="12" cy="12" r="3.4" fill="none" stroke="currentColor" stroke-width="1.7"/><circle cx="16.7" cy="7.3" r="0.9" fill="currentColor"/></svg>',
        'Facebook' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14.2 20v-7.1h2.4l.4-2.7h-2.8V8.6c0-.8.2-1.3 1.4-1.3H17V4.9c-.2 0-1.1-.1-2.1-.1-2.1 0-3.5 1.3-3.5 3.6v1.8H9v2.7h2.4V20h2.8Z" fill="currentColor"/></svg>',
        'YouTube' => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.2" y="7" width="17.6" height="10.2" rx="2.6" fill="none" stroke="currentColor" stroke-width="1.7"/><path d="M10.6 9.8 15.2 12l-4.6 2.2V9.8Z" fill="currentColor"/></svg>',
        default => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7.2 9.4H4.8V19h2.4V9.4ZM6 4.8a1.4 1.4 0 1 0 0 2.8 1.4 1.4 0 0 0 0-2.8ZM19.2 19v-5.4c0-2.6-1.4-3.8-3.3-3.8-1.5 0-2.2.8-2.6 1.4V9.4H11c0 1.8 0 9.6 0 9.6h2.4v-5.3c0-.3 0-.5.1-.7.2-.5.7-1 1.5-1 1 0 1.4.8 1.4 1.9V19h2.8Z" fill="currentColor"/></svg>',
    };
}

function mail_chip(): string
{
    $email = trim((string) (site_config()['contact_email'] ?? ''));
    if ($email === '') {
        return '';
    }
    $icon = '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="5.5" width="17" height="13" rx="1.6" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M4.2 7.2 12 12.4l7.8-5.2" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>';
    return '<a class="mail-chip" href="mailto:' . e($email) . '"><span class="mail-chip-mark">' . $icon . '</span><span class="mail-chip-copy"><small>Email</small><strong>' . e($email) . '</strong></span></a>';
}

function filter_icon(string $name): string
{
    return match ($name) {
        'All' => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="4" width="6" height="6" rx="1.2" fill="currentColor"/><rect x="14" y="4" width="6" height="6" rx="1.2" fill="currentColor"/><rect x="4" y="14" width="6" height="6" rx="1.2" fill="currentColor"/><rect x="14" y="14" width="6" height="6" rx="1.2" fill="currentColor"/></svg>',
        'Films' => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="6" width="14" height="12" rx="1.5" fill="none" stroke="currentColor" stroke-width="1.7"/><path d="M9 6v12M15 6v12M5 10h14M5 14h14" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>',
        'Documentaries' => '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8" fill="none" stroke="currentColor" stroke-width="1.7"/><path d="M10 9.2 16 12l-6 2.8V9.2Z" fill="currentColor"/></svg>',
        'Award Shows' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5h8v3a4 4 0 0 1-8 0V5Z" fill="none" stroke="currentColor" stroke-width="1.7"/><path d="M9 16h6M10 16v3h4v-3" fill="none" stroke="currentColor" stroke-width="1.7"/><path d="M16 6h3v2a3 3 0 0 1-3 3M8 6H5v2a3 3 0 0 0 3 3" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>',
        'Events' => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="6" width="16" height="14" rx="1.5" fill="none" stroke="currentColor" stroke-width="1.7"/><path d="M4 10h16M8 4v4M16 4v4" fill="none" stroke="currentColor" stroke-width="1.7"/></svg>',
        'Digital Campaigns' => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="5" width="16" height="11" rx="1.5" fill="none" stroke="currentColor" stroke-width="1.7"/><path d="M8 20h8M12 16v4" fill="none" stroke="currentColor" stroke-width="1.7"/></svg>',
        default => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 10v4h3l5 3V7L8 10H5Z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="M16.5 9.5a3 3 0 0 1 0 5" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>',
    };
}

function render_head(array $seo): void
{
    $site = site_config();
    $title = document_title((string) ($seo['title'] ?? ''));
    $description = (string) ($seo['description'] ?? $site['description']);
    $path = (string) ($seo['path'] ?? '/');
    $image = (string) ($seo['image'] ?? '/images/hero-stage.jpg');
    $canonical = absolute_url($path);
    $socialImage = preg_match('#^https?://#i', $image) ? $image : absolute_url($image);
    $keywords = trim((string) ($seo['keywords'] ?? ''));
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<meta name="theme-color" content="#080808">';
    echo '<title>' . e($title) . '</title>';
    echo '<meta name="description" content="' . e($description) . '">';
    if ($keywords !== '') {
        echo '<meta name="keywords" content="' . e($keywords) . '">';
    }
    if ($canonical !== '') {
        echo '<link rel="canonical" href="' . e($canonical) . '">';
    }
    echo '<meta property="og:title" content="' . e($title) . '">';
    echo '<meta property="og:description" content="' . e($description) . '">';
    echo '<meta property="og:type" content="website">';
    if ($canonical !== '') {
        echo '<meta property="og:url" content="' . e($canonical) . '">';
    }
    if ($socialImage !== '') {
        echo '<meta property="og:image" content="' . e($socialImage) . '">';
    }
    echo '<meta name="twitter:card" content="summary_large_image">';
    echo '<meta name="twitter:title" content="' . e($title) . '">';
    echo '<meta name="twitter:description" content="' . e($description) . '">';
    if ($socialImage !== '') {
        echo '<meta name="twitter:image" content="' . e($socialImage) . '">';
    }
    echo '<link rel="icon" type="image/svg+xml" href="/favicon.svg">';
    echo '<link rel="preconnect" href="https://fonts.googleapis.com">';
    echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>';
    echo '<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500;1,600&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">';
    echo '<link rel="stylesheet" href="/assets/css/site.css">';
    echo '<link rel="stylesheet" href="/assets/css/extra.css">';
    if (!empty($seo['cms'])) {
        echo '<link rel="stylesheet" href="/assets/css/cms.css">';
    }
    echo json_ld_script($seo['jsonld'] ?? null);
    echo '</head><body>';
}

function render_header(string $path): void
{
    echo '<a class="skip-link" href="#main">Skip to content</a>';
    echo '<header class="site-header"><div class="container header-bar">';
    echo '<a class="logo" href="/"><img src="/brand/sur-logo.png" alt="SUR Productions" decoding="async">';
    echo '<span class="logo-tag" aria-hidden="true"><span>Films</span><i></i><span>Documentaries</span><i></i><span>Events</span><i></i><span>Digital</span><i></i><span>Communications</span></span></a>';
    echo '<nav class="desktop-nav" aria-label="Primary">';
    foreach (nav_items() as $item) {
        echo '<a href="' . e($item['to']) . '"' . nav_current($item['to'], $path) . '>' . e($item['label']) . '</a>';
    }
    echo '<a class="btn btn-line has-arrow" href="/contact">Let\'s collaborate</a></nav>';
    echo '<button class="menu-toggle" type="button" aria-expanded="false" aria-controls="mobile-menu"><span class="sr-only">Open menu</span><span class="menu-icon" aria-hidden="true"></span></button>';
    echo '</div><div id="mobile-menu" class="mobile-nav" inert><nav aria-label="Mobile">';
    foreach (nav_items() as $item) {
        echo '<a href="' . e($item['to']) . '"' . nav_current($item['to'], $path) . '><span>' . e($item['label']) . '</span></a>';
    }
    echo '<a class="btn btn-gold has-arrow" href="/contact">Let\'s collaborate</a></nav></div></header>';
}

function render_footer(): void
{
    echo '<footer class="site-footer"><div class="container"><div class="footer-grid"><div class="footer-brand">';
    echo '<a class="logo footer-logo" href="/"><img src="/brand/sur-logo.png" alt="SUR Productions" decoding="async"></a>';
    echo '<p>Films, documentaries, events, digital and communications. Stories, experiences and communication that make an impact.</p>';
    echo '<nav class="footer-social" aria-label="Social media">';
    foreach (social_links() as $item) {
        $external = $item['href'] !== '';
        $href = $external ? $item['href'] : '/contact';
        $attrs = $external ? ' target="_blank" rel="noreferrer noopener"' : '';
        echo '<a href="' . e($href) . '"' . $attrs . ' aria-label="' . e($item['name']) . '">' . social_icon($item['name']) . '</a>';
    }
    echo '</nav></div><div><h2>Navigate</h2><ul>';
    foreach (nav_items() as $item) {
        echo '<li><a href="' . e($item['to']) . '">' . e($item['label']) . '</a></li>';
    }
    echo '</ul></div><div><h2>Services</h2><ul>';
    foreach (services() as $service) {
        echo '<li><a href="/services/' . e($service['slug']) . '">' . e($service['title']) . '</a></li>';
    }
    echo '</ul></div><div><h2>Enquiry</h2>' . mail_chip() . '<a class="text-link" href="/contact">Start an enquiry</a></div></div>';
    echo '<div class="footer-base"><p>© ' . date('Y') . ' SUR Productions. All rights reserved.</p><nav aria-label="Legal"><a href="/privacy">Privacy Policy</a><a href="/terms">Terms and Conditions</a></nav></div></div></footer>';
}

function render_public(array $seo, callable $body): void
{
    $path = trim((string) ($seo['path'] ?? '/'), '/');
    render_head($seo);
    echo '<div class="min-h-screen bg-black font-sans text-cream antialiased">';
    render_header($path);
    echo '<main id="main">';
    $body();
    echo '</main>';
    render_footer();
    echo '</div><script src="/assets/js/site.js"></script></body></html>';
}

function page_hero(string $kicker, string $title, string $lede = '', string $image = '', string $className = '', string $after = ''): void
{
    $classes = trim('page-hero' . ($image !== '' ? ' has-image' : '') . ($className !== '' ? ' ' . $className : ''));
    echo '<header class="' . e($classes) . '">';
    if ($image !== '') {
        echo '<img src="' . e($image) . '" alt="">';
        echo '<div class="hero-shade" aria-hidden="true"></div>';
    }
    echo '<div class="container page-hero-content">';
    if ($kicker !== '') {
        echo '<p class="kicker">' . e($kicker) . '</p>';
    }
    echo '<h1>' . e($title) . '</h1>';
    if ($lede !== '') {
        echo '<p class="lede">' . e($lede) . '</p>';
    }
    if ($after !== '') {
        echo $after;
    }
    echo '</div></header>';
}

function render_work_showcase(string $variant, bool $showCta): void
{
    echo '<section class="work-showcase work-showcase-' . e($variant) . '" id="work" aria-labelledby="work-title" data-filter-group>';
    echo '<div class="work-showcase-glow" aria-hidden="true"></div><div class="container">';
    echo '<div class="work-showcase-head"><p class="kicker work-kicker">Our work</p><h2 id="work-title">Pictures with a point of view.</h2>';
    echo '<p class="lede">Films, documentaries, award shows, events, digital campaigns and more.</p></div>';
    echo '<div class="work-filters" role="toolbar" aria-label="Filter work">';
    foreach (project_categories() as $item) {
        $active = $item === 'All' ? ' is-active' : '';
        $pressed = $item === 'All' ? 'true' : 'false';
        echo '<button type="button" class="' . trim($active) . '" data-filter="' . e($item) . '" aria-pressed="' . $pressed . '">' . filter_icon($item) . '<span>' . e($item) . '</span></button>';
    }
    echo '</div><div class="work-bento" data-grid>';
    foreach (work_highlights() as $item) {
        echo '<a href="/work/' . e($item['slug']) . '" class="work-tile is-' . e($item['size']) . '" data-filters="' . e(implode('|', $item['filters'])) . '">';
        echo '<img src="' . e($item['image']) . '" alt="" loading="lazy" decoding="async"><span class="work-tile-shade" aria-hidden="true"></span>';
        echo '<span class="work-tile-badge">' . e($item['category']) . '</span><span class="work-tile-copy"><strong>' . e($item['title']) . '</strong><em>' . e($item['line']) . '</em></span>';
        echo '<span class="work-tile-go" aria-hidden="true">↗</span></a>';
    }
    echo '</div>';
    if ($showCta) {
        echo '<div class="work-showcase-cta"><a class="btn btn-line has-arrow" href="/work">Explore our work</a></div>';
    }
    echo '</div></section>';
}
