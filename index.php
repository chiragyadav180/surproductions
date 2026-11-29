<?php

declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/content.php';
require __DIR__ . '/includes/events.php';
require __DIR__ . '/includes/seo.php';
require __DIR__ . '/includes/copy.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/event-view.php';
require __DIR__ . '/includes/pages.php';
require __DIR__ . '/includes/cms.php';

$path = request_path();

if ($path === 'sitemap.xml') {
    header('Content-Type: application/xml; charset=UTF-8');
    echo sitemap_xml();
    exit;
}
if ($path === 'robots.txt') {
    header('Content-Type: text/plain; charset=UTF-8');
    echo robots_txt();
    exit;
}
if ($path === 'llms.txt') {
    header('Content-Type: text/plain; charset=UTF-8');
    echo llms_txt();
    exit;
}

if ($path === 'cms/admin' || str_starts_with($path, 'cms/admin/')) {
    $rest = trim(substr($path, strlen('cms/admin')), '/');
    cms_dispatch($rest);
    exit;
}

if (preg_match('#^events/preview/([A-Za-z0-9-]+)$#', $path, $match)) {
    if (!current_admin()) {
        redirect('/cms/admin/login');
    }
    show_event($match[1], true);
    exit;
}

if ($path === '') {
    show_home();
} elseif ($path === 'about') {
    show_about();
} elseif ($path === 'work') {
    show_work();
} elseif (preg_match('#^work/([a-z0-9-]+)$#', $path, $match)) {
    show_project($match[1]);
} elseif ($path === 'services') {
    show_services();
} elseif (preg_match('#^services/([a-z0-9-]+)$#', $path, $match)) {
    show_service($match[1]);
} elseif ($path === 'events') {
    show_events();
} elseif (preg_match('#^events/([a-z0-9-]+)$#', $path, $match)) {
    show_event($match[1]);
} elseif ($path === 'clients') {
    show_clients();
} elseif ($path === 'contact') {
    show_contact();
} elseif ($path === 'privacy') {
    show_privacy();
} elseif ($path === 'terms') {
    show_terms();
} else {
    show_not_found();
}
