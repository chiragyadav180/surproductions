<?php

declare(strict_types=1);

function fact_icon(string $name): string
{
    $open = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">';
    $body = match ($name) {
        'Date' => '<rect x="3.5" y="5" width="17" height="15" rx="2"/><path d="M3.5 10h17M8 3.5v3M16 3.5v3"/>',
        'Venue' => '<path d="M12 21s6.5-5.2 6.5-10a6.5 6.5 0 1 0-13 0c0 4.8 6.5 10 6.5 10z"/><circle cx="12" cy="11" r="2.2"/>',
        'Format' => '<rect x="4" y="4" width="7" height="7" rx="1.4"/><rect x="13" y="4" width="7" height="7" rx="1.4"/><rect x="4" y="13" width="7" height="7" rx="1.4"/><rect x="13" y="13" width="7" height="7" rx="1.4"/>',
        'Expected gathering' => '<circle cx="9" cy="9" r="2.4"/><circle cx="16" cy="10" r="2"/><path d="M4.5 18.5c.6-2.4 2.5-3.6 4.5-3.6s3.9 1.2 4.5 3.6M14 15.2c1.3-.4 2.6-.2 3.6.6 1 .8 1.6 2 1.9 2.7"/>',
        'Organising identity' => '<circle cx="12" cy="12" r="7.5"/><path d="M12 8.2l1.1 2.2 2.4.3-1.8 1.7.4 2.4L12 13.6 9.9 14.8l.4-2.4-1.8-1.7 2.4-.3z"/>',
        default => '<path d="M12 3.5l1.4 4.3L18 9.2l-4.6 1.4L12 15l-1.4-4.4L6 9.2l4.6-1.4z"/><path d="M17.5 14.5l.6 1.8 1.9.6-1.9.6-.6 1.8-.6-1.8-1.8-.6 1.8-.6z"/>',
    };
    return $open . $body . '</svg>';
}

function sections_for(array $event, string $placement): array
{
    $items = [];
    foreach ($event['sections'] ?? [] as $item) {
        if (($item['visible'] ?? true) === false) {
            continue;
        }
        if (empty($item['heading']) && empty($item['body']) && empty($item['image'])) {
            continue;
        }
        $place = in_array($item['placement'] ?? '', ['after-speakers', 'after-experiences'], true) ? $item['placement'] : 'opening';
        if ($place === $placement) {
            $items[] = $item;
        }
    }
    return $items;
}

function placed_count(array $event, string $placement): int
{
    $order = ['opening', 'after-speakers', 'after-experiences'];
    $index = array_search($placement, $order, true);
    $sum = 0;
    foreach (array_slice($order, 0, max((int) $index, 0)) as $key) {
        $sum += count(sections_for($event, $key));
    }
    return $sum;
}

function render_story(array $event, string $placement, int $startIndex = 0): void
{
    $sections = sections_for($event, $placement);
    if (!$sections) {
        return;
    }
    echo '<div class="event-sections">';
    foreach ($sections as $index => $section) {
        $anchor = slugify((string) ($section['heading'] ?? '')) ?: $section['id'];
        echo '<section class="section event-section" id="' . e($anchor) . '" aria-labelledby="section-' . e($section['id']) . '">';
        echo '<div class="container event-block">';
        if (!empty($section['image'])) {
            echo '<figure class="event-section-media"><img src="' . e($section['image']) . '" alt="' . e($section['imageAlt'] ?? '') . '"></figure>';
        }
        echo '<div class="event-block-copy"><div class="event-section-kicker"><p class="index">' . e(str_pad((string) ($startIndex + $index + 1), 2, '0', STR_PAD_LEFT)) . '</p>';
        if (!empty($section['icon'])) {
            echo '<p class="kicker">' . e($section['icon']) . '</p>';
        }
        echo '</div>';
        if (!empty($section['heading'])) {
            echo '<h2 id="section-' . e($section['id']) . '">' . e($section['heading']) . '</h2>';
        } else {
            echo '<h2 id="section-' . e($section['id']) . '" class="sr-only">Section</h2>';
        }
        if (!empty($section['subtitle'])) {
            echo '<p class="event-section-lead">' . e($section['subtitle']) . '</p>';
        }
        echo render_section_copy((string) ($section['body'] ?? ''));
        echo '</div></div></section>';
    }
    echo '</div>';
}

function render_event_card(array $event): void
{
    $image = event_image($event);
    $when = format_event_when($event);
    $place = format_event_place($event);
    $meta = implode(' · ', array_filter([$when, $place[1] ?? ($event['city'] ?? '')])) ?: label_for(event_statuses(), (string) ($event['eventStatus'] ?? ''));
    echo '<article class="event-card" data-event-status="' . e($event['eventStatus'] ?? '') . '"><a href="/events/' . e($event['slug']) . '">';
    echo '<div class="event-card-media">';
    echo $image !== '' ? '<img src="' . e($image) . '" alt="">' : '<span class="event-panel-fallback" aria-hidden="true"></span>';
    echo '</div><div class="event-card-copy"><p class="kicker">' . e($event['category'] ?: label_for(event_statuses(), (string) ($event['eventStatus'] ?? ''))) . '</p>';
    echo '<h3>' . e($event['title']) . '</h3><p class="event-card-meta">' . e($meta) . '</p>';
    if (!empty($event['shortDescription'])) {
        echo '<p>' . e(plain_excerpt((string) $event['shortDescription'])) . '</p>';
    }
    echo '<span class="text-link">Explore event</span></div></a></article>';
}

function render_event_feature(array $event): void
{
    $image = $event['heroImage'] ?: event_image($event);
    $when = format_event_when($event);
    $place = implode(', ', array_filter(format_event_place($event)));
    echo '<article class="event-feature" data-event-status="' . e($event['eventStatus'] ?? '') . '"><a href="/events/' . e($event['slug']) . '">';
    echo '<div class="event-feature-media">';
    echo $image !== '' ? '<img src="' . e($image) . '" alt="' . e($event['heroAlt'] ?? '') . '">' : '<span class="event-panel-fallback" aria-hidden="true"></span>';
    echo '</div><div class="event-feature-copy"><p class="kicker">Featured</p><h2>' . e($event['title']) . '</h2>';
    if (!empty($event['subtitle'])) {
        echo '<p class="event-subtitle">' . e($event['subtitle']) . '</p>';
    }
    echo '<p class="event-card-meta">' . e(implode(' · ', array_filter([$when, $place]))) . '</p>';
    if (!empty($event['shortDescription'])) {
        echo '<p>' . e(plain_excerpt((string) $event['shortDescription'])) . '</p>';
    }
    echo '<span class="text-link">Explore event</span></div></a></article>';
}

function render_event_page(array $event, array $related = []): void
{
    $when = format_event_when($event);
    $place = format_event_place($event);
    $blocks = visible_page_blocks($event);
    $hero = $event['heroImage'] ?: ($event['coverImage'] ?? '');
    $intro = trim((string) ($event['description'] ?: $event['shortDescription'] ?? ''));
    $where = implode(' · ', array_filter($place));
    $whenLabel = $when;
    if ($when !== '' && ($event['dateStatus'] ?? '') === 'tentative' && !preg_match('/proposed|tentative/i', $when)) {
        $whenLabel .= ' · Tentative';
    }
    $blockKeys = array_map(static fn ($block) => $block['key'], $blocks);
    $storyVisible = in_array('story', $blockKeys, true);
    $speakersShown = in_array('speakers', $blockKeys, true);
    $zonesShown = in_array('zones', $blockKeys, true);
    $audienceShown = in_array('audience', $blockKeys, true);

    echo '<article class="event-page"><header class="event-hero ' . ($hero !== '' ? 'has-image' : 'is-plain') . '">';
    if ($hero === '') {
        echo '<div class="hero-shade" aria-hidden="true"></div>';
    }
    echo '<div class="container event-hero-layout">';
    if ($hero !== '') {
        echo '<div class="event-poster"><img src="' . e($hero) . '" alt="' . e($event['heroAlt'] ?: $event['title']) . '"></div>';
    }
    echo '<div class="event-hero-copy"><p class="kicker">' . e($event['category'] ?: 'Event') . '</p><h1>' . e($event['title']) . '</h1>';
    if (!empty($event['subtitle'])) {
        echo '<p class="event-subtitle">' . e($event['subtitle']) . '</p>';
    }
    if (!empty($event['tagline'])) {
        echo '<p class="event-tagline">' . e($event['tagline']) . '</p>';
    }
    if (!empty($event['presentedBy'])) {
        echo '<p class="event-credit">' . e($event['presentedBy']) . '</p>';
    }
    echo '<ul class="event-hero-meta"><li>' . e(label_for(event_statuses(), (string) $event['eventStatus'])) . '</li>';
    if ($whenLabel !== '') {
        echo '<li>' . e($whenLabel) . '</li>';
    }
    if ($where !== '') {
        echo '<li>' . e($where) . '</li>';
    }
    echo '</ul>';
    $action = null;
    if (!empty($event['registrationUrl'])) {
        $action = ['href' => $event['registrationUrl'], 'label' => 'Register your interest', 'external' => (bool) preg_match('#^https?:#i', $event['registrationUrl'])];
    } elseif (!empty($event['ctaVisible'])) {
        $news = null;
        foreach ($event['sections'] ?? [] as $section) {
            if (($section['visible'] ?? true) !== false && preg_match('/news|update/i', (string) ($section['heading'] ?? ''))) {
                $news = $section;
                break;
            }
        }
        $action = [
            'href' => $news ? '#' . (slugify((string) $news['heading']) ?: $news['id']) : '#event-cta',
            'label' => 'Stay updated',
            'external' => false,
        ];
    }
    if ($action) {
        $attrs = $action['external'] ? ' target="_blank" rel="noreferrer"' : '';
        echo '<div class="event-hero-actions"><a class="btn btn-gold has-arrow" href="' . e($action['href']) . '"' . $attrs . '>' . e($action['label']) . '</a></div>';
    }
    echo '</div></div></header>';

    $facts = array_values(array_filter([
        !empty($event['subtitle']) ? ['Theme', $event['subtitle'], false] : null,
        !empty($event['formatLabel']) ? ['Format', $event['formatLabel'], false] : null,
        $when !== '' ? ['Date', $when, false] : null,
        ($venue = implode(', ', array_filter($place))) !== '' ? ['Venue', $venue, false] : null,
        !empty($event['attendanceText']) ? ['Expected gathering', $event['attendanceText'], true] : null,
        !empty($event['presentedBy']) ? ['Organising identity', $event['presentedBy'], true] : null,
    ]));
    if ($facts) {
        echo '<section class="section event-details" aria-labelledby="event-details"><div class="container"><div class="section-head"><p class="kicker">At a glance</p><h2 id="event-details">Event details</h2></div><div class="event-fact-grid">';
        foreach ($facts as [$label, $value, $wide]) {
            echo '<article class="event-fact' . ($wide ? ' is-wide' : '') . '"><span class="event-fact-icon" aria-hidden="true">' . fact_icon($label) . '</span><h3>' . e($label) . '</h3><p>' . e($value) . '</p></article>';
        }
        echo '</div></div></section>';
    }

    if ($intro !== '') {
        echo '<section class="section event-intro"><div class="container"><div class="event-intro-copy">' . render_prose($intro, (string) $event['title']);
        if (!empty($event['videoUrl'])) {
            echo '<p><a class="text-link" href="' . e($event['videoUrl']) . '" target="_blank" rel="noreferrer">Watch the film</a></p>';
        }
        echo '</div></div></section>';
    }

    foreach ($blocks as $block) {
        $key = $block['key'];
        if ($key === 'story') {
            render_story($event, 'opening');
            if ($storyVisible && !$speakersShown) {
                render_story($event, 'after-speakers', placed_count($event, 'after-speakers'));
            }
        } elseif ($key === 'highlights') {
            render_highlights($event);
        } elseif ($key === 'speakers') {
            render_speakers($event);
            if ($storyVisible) {
                render_story($event, 'after-speakers', placed_count($event, 'after-speakers'));
            }
        } elseif ($key === 'agenda') {
            render_agenda($event);
        } elseif ($key === 'zones') {
            render_zones($event);
            if ($storyVisible && !$audienceShown) {
                render_story($event, 'after-experiences', placed_count($event, 'after-experiences'));
            }
        } elseif ($key === 'audience') {
            render_audience($event);
            if ($storyVisible) {
                render_story($event, 'after-experiences', placed_count($event, 'after-experiences'));
            }
        } elseif ($key === 'benefits') {
            render_benefits($event);
        } elseif ($key === 'media') {
            render_media_notes($event);
        } elseif ($key === 'gallery') {
            render_event_gallery($event);
        } elseif ($key === 'cta') {
            render_event_cta($event);
        }
    }
    if ($storyVisible && !$zonesShown && !$audienceShown) {
        render_story($event, 'after-experiences', placed_count($event, 'after-experiences'));
    }
    if (!in_array('cta', $blockKeys, true)) {
        render_event_closing($event);
    }
    if ($related) {
        echo '<section class="section" aria-labelledby="related-events"><div class="container"><div class="section-head section-head-row"><h2 id="related-events">Other events</h2><a class="text-link" href="/events">All events</a></div><div class="event-card-grid">';
        foreach ($related as $item) {
            render_event_card($item);
        }
        echo '</div></div></section>';
    }
    echo '</article>';
}

function render_highlights(array $event): void
{
    $items = array_values(array_filter($event['highlights'] ?? [], static fn ($item) => ($item['title'] ?? '') || ($item['description'] ?? '')));
    echo '<section class="section" aria-labelledby="event-highlights"><div class="container"><div class="section-head"><p class="kicker">Highlights</p><h2 id="event-highlights">What this event holds</h2></div><div class="event-card-grid">';
    foreach ($items as $index => $item) {
        echo '<article class="event-panel">';
        if (!empty($item['image'])) {
            echo '<div class="event-panel-media"><img src="' . e($item['image']) . '" alt=""></div>';
        } else {
            echo '<p class="index">' . e(str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT)) . '</p>';
        }
        if (!empty($item['title'])) {
            echo '<h3>' . e($item['title']) . '</h3>';
        }
        if (!empty($item['description'])) {
            echo '<p>' . e($item['description']) . '</p>';
        }
        echo '</article>';
    }
    echo '</div></div></section>';
}

function person_initials(string $name): string
{
    $parts = array_slice(preg_split('/\s+/', trim($name)) ?: [], 0, 2);
    $letters = '';
    foreach ($parts as $part) {
        $letters .= mb_strtoupper(mb_substr($part, 0, 1));
    }
    return $letters;
}

function render_speakers(array $event): void
{
    $people = array_values(array_filter($event['speakers'] ?? [], static fn ($item) => ($item['name'] ?? '') !== ''));
    $proposed = false;
    foreach ($people as $person) {
        if (($person['confirmation'] ?? '') !== 'confirmed') {
            $proposed = true;
        }
    }
    $note = (string) ($event['speakersNote'] ?? '');
    if ($note === '' && $proposed) {
        $note = 'Appearances marked proposed are subject to invitation, availability, written confirmation and final programme approval.';
    }
    echo '<section class="section" aria-labelledby="event-speakers"><div class="container"><div class="section-head"><p class="kicker">Speakers and guests</p><h2 id="event-speakers">' . e($event['speakersTitle'] ?: 'Voices on the programme') . '</h2>';
    if ($note !== '') {
        echo '<p class="event-notice">' . e($note) . '</p>';
    }
    echo '</div><div class="event-people">';
    foreach ($people as $person) {
        $photoClass = empty($person['photo']) ? ' is-initials' : '';
        echo '<article class="event-person"><div class="event-person-photo' . $photoClass . '">';
        if (!empty($person['photo'])) {
            echo '<img src="' . e($person['photo']) . '" alt="' . e($person['name']) . '">';
        } else {
            echo '<span aria-hidden="true">' . e(person_initials((string) $person['name'])) . '</span>';
        }
        echo '</div><div><p class="event-badge">' . e(label_for(confirmations(), (string) ($person['confirmation'] ?? ''))) . '</p><h3>' . e($person['name']) . '</h3>';
        if (!empty($person['designation'])) {
            echo '<p class="event-role">' . e($person['designation']) . '</p>';
        }
        if (!empty($person['sessionTitle'])) {
            echo '<p class="event-role">' . e($person['sessionTitle']) . '</p>';
        }
        if (!empty($person['category'])) {
            echo '<p class="kicker">' . e($person['category']) . '</p>';
        }
        if (!empty($person['bio'])) {
            echo '<p>' . e($person['bio']) . '</p>';
        }
        echo '</div></article>';
    }
    echo '</div></div></section>';
}

function render_agenda(array $event): void
{
    $sessions = array_values(array_filter($event['sessions'] ?? [], static fn ($item) => ($item['title'] ?? '') !== ''));
    $heading = ($event['scheduleStatus'] ?? '') === 'final' ? 'The running order' : 'The shape of the day';
    echo '<section class="section" aria-labelledby="event-agenda"><div class="container"><div class="section-head"><p class="kicker">Agenda</p><h2 id="event-agenda">' . e($heading) . '</h2></div><ol class="event-agenda">';
    foreach ($sessions as $session) {
        $time = implode(' – ', array_filter([$session['startTime'] ?? '', $session['endTime'] ?? ''])) ?: 'Time to be set';
        echo '<li><div class="event-agenda-time"><strong>' . e($session['category'] ?: 'Session') . '</strong><span>' . e($time) . '</span></div><div><h3>' . e($session['title']) . '</h3>';
        if (!empty($session['speakers'])) {
            echo '<p class="event-role">' . e($session['speakers']) . '</p>';
        }
        if (!empty($session['stage'])) {
            echo '<p class="event-role">' . e($session['stage']) . '</p>';
        }
        if (!empty($session['description'])) {
            echo '<p>' . e($session['description']) . '</p>';
        }
        if (($session['confirmation'] ?? '') !== 'confirmed') {
            echo '<p class="event-badge">' . e(label_for(confirmations(), (string) $session['confirmation'])) . '</p>';
        }
        echo '</div></li>';
    }
    echo '</ol></div></section>';
}

function render_zones(array $event): void
{
    $zones = array_values(array_filter($event['zones'] ?? [], static fn ($item) => ($item['title'] ?? '') || ($item['description'] ?? '')));
    echo '<section class="section" aria-labelledby="event-zones"><div class="container"><div class="section-head"><p class="kicker">Experiences</p><h2 id="event-zones">' . e($event['zonesTitle'] ?: 'Experiences') . '</h2>';
    if (!empty($event['zonesIntro'])) {
        echo '<p class="event-section-lead">' . e($event['zonesIntro']) . '</p>';
    }
    echo '</div><div class="event-card-grid">';
    foreach ($zones as $zone) {
        echo '<article class="event-panel">';
        if (!empty($zone['image'])) {
            echo '<div class="event-panel-media"><img src="' . e($zone['image']) . '" alt=""></div>';
        }
        if (!empty($zone['category'])) {
            echo '<p class="kicker">' . e($zone['category']) . '</p>';
        }
        if (!empty($zone['title'])) {
            echo '<h3>' . e($zone['title']) . '</h3>';
        }
        if (!empty($zone['description'])) {
            echo '<p>' . e($zone['description']) . '</p>';
        }
        echo '</article>';
    }
    echo '</div></div></section>';
}

function render_audience(array $event): void
{
    echo '<section class="section" aria-labelledby="event-audience"><div class="container"><div class="section-head"><p class="kicker">Audience</p><h2 id="event-audience">Who it is for</h2></div><ul class="event-chips">';
    foreach ($event['audiences'] ?? [] as $item) {
        echo '<li>' . e($item['label']) . '</li>';
    }
    echo '</ul></div></section>';
}

function render_benefits(array $event): void
{
    $items = array_values(array_filter($event['benefits'] ?? [], static fn ($item) => ($item['title'] ?? '') || ($item['description'] ?? '')));
    echo '<section class="section" aria-labelledby="event-benefits"><div class="container"><div class="section-head"><p class="kicker">Outcomes</p><h2 id="event-benefits">Why it matters</h2></div><div class="event-benefit-grid">';
    foreach ($items as $item) {
        echo '<article>';
        if (!empty($item['title'])) {
            echo '<h3>' . e($item['title']) . '</h3>';
        }
        if (!empty($item['description'])) {
            echo '<p>' . e($item['description']) . '</p>';
        }
        echo '</article>';
    }
    echo '</div></div></section>';
}

function render_media_notes(array $event): void
{
    $phases = array_values(array_filter([
        ['Before', $event['media']['before'] ?? ''],
        ['During', $event['media']['during'] ?? ''],
        ['After', $event['media']['after'] ?? ''],
    ], static fn ($item) => $item[1] !== ''));
    echo '<section class="section" aria-labelledby="event-media"><div class="container"><div class="section-head"><p class="kicker">Media</p><h2 id="event-media">Media and communication</h2></div>';
    if ($phases) {
        echo '<div class="event-phase-grid">';
        foreach ($phases as [$label, $copy]) {
            echo '<article><p class="kicker">' . e($label) . '</p><p>' . e($copy) . '</p></article>';
        }
        echo '</div>';
    }
    if (!empty($event['media']['coverage'])) {
        echo '<div class="event-extra"><h3>Coverage</h3><p>' . e($event['media']['coverage']) . '</p></div>';
    }
    if (!empty($event['media']['press'])) {
        echo '<div class="event-extra"><h3>Press</h3><p>' . e($event['media']['press']) . '</p></div>';
    }
    if (!empty($event['media']['social'])) {
        echo '<ul class="event-social">';
        foreach ($event['media']['social'] as $item) {
            echo '<li><a href="' . e($item['url']) . '" target="_blank" rel="noreferrer">' . e($item['label'] ?: $item['url']) . '</a></li>';
        }
        echo '</ul>';
    }
    echo '</div></section>';
}

function render_event_gallery(array $event): void
{
    $images = array_values(array_filter($event['gallery'] ?? [], static fn ($item) => ($item['url'] ?? '') !== ''));
    if (!$images) {
        return;
    }
    echo '<section class="section" aria-labelledby="event-gallery"><div class="container"><div class="section-head"><h2 id="event-gallery">Gallery</h2></div><div class="gallery event-gallery">';
    foreach ($images as $image) {
        echo '<figure><img src="' . e($image['url']) . '" alt="' . e($image['alt'] ?: ($image['caption'] ?? '')) . '">';
        if (!empty($image['caption']) || !empty($image['credit'])) {
            echo '<figcaption>' . e($image['caption'] ?? '');
            if (!empty($image['credit'])) {
                echo '<span>' . e($image['credit']) . '</span>';
            }
            echo '</figcaption>';
        }
        echo '</figure>';
    }
    echo '</div></div></section>';
}

function format_updated(?string $iso): string
{
    if (!$iso) {
        return '';
    }
    try {
        $date = new DateTimeImmutable($iso);
    } catch (Exception) {
        return '';
    }
    return $date->setTimezone(new DateTimeZone('Asia/Kolkata'))->format('j F Y');
}

function render_closing_lines(array $event): void
{
    $updated = format_updated($event['updatedAt'] ?? '');
    if (empty($event['presentedBy']) && $updated === '') {
        return;
    }
    echo '<div class="event-closing">';
    if (!empty($event['presentedBy'])) {
        echo '<p class="event-credit">' . e($event['presentedBy']) . '</p>';
    }
    if ($updated !== '') {
        echo '<p class="event-updated">Last updated ' . e($updated) . '</p>';
    }
    echo '</div>';
}

function render_event_cta(array $event): void
{
    $actions = array_values(array_filter([
        !empty($event['registrationUrl']) ? ['Register', $event['registrationUrl']] : null,
        !empty($event['ticketUrl']) ? ['Tickets', $event['ticketUrl']] : null,
        !empty($event['enquiryUrl']) ? ['Enquire', $event['enquiryUrl']] : null,
    ]));
    $kicker = $actions ? (label_for(registration_statuses(), (string) ($event['registrationStatus'] ?? '')) ?: 'Attend') : 'Subject to confirmation';
    echo '<section class="section event-cta-band" id="event-cta" aria-labelledby="event-cta"><div class="container event-cta-inner"><div>';
    echo '<p class="kicker">' . e($kicker) . '</p><h2 id="event-cta">' . e($event['ctaText'] ?: 'Stay updated') . '</h2>';
    if (!empty($event['tagline'])) {
        echo '<p class="event-tagline">' . e($event['tagline']) . '</p>';
    }
    if (!empty($event['disclaimer'])) {
        echo '<p>' . e($event['disclaimer']) . '</p>';
    }
    if (!$actions) {
        echo '<p>Audience registration, sponsorship, exhibition and media enquiries will be published here only after those channels are active.</p>';
    }
    render_closing_lines($event);
    echo '</div>';
    if ($actions) {
        echo '<div class="event-cta-actions">';
        foreach ($actions as $index => [$label, $href]) {
            $class = $index === 0 ? 'btn-gold' : 'btn-line';
            $external = str_starts_with($href, 'http');
            $attrs = $external ? ' target="_blank" rel="noreferrer"' : '';
            echo '<a class="btn ' . $class . ' has-arrow" href="' . e($href) . '"' . $attrs . '>' . e($label) . '</a>';
        }
        echo '</div>';
    }
    echo '</div></section>';
}

function render_event_closing(array $event): void
{
    if (empty($event['presentedBy']) && empty($event['disclaimer']) && empty($event['updatedAt'])) {
        return;
    }
    echo '<section class="section event-cta-band" aria-label="Event credit"><div class="container">';
    if (!empty($event['disclaimer'])) {
        echo '<p>' . e($event['disclaimer']) . '</p>';
    }
    render_closing_lines($event);
    echo '</div></section>';
}

function render_home_events(): void
{
    $events = array_slice(array_values(array_filter(published_events(), static fn ($event) => !empty($event['homepage']))), 0, 3);
    if (!$events) {
        return;
    }
    $layout = count($events) === 1 ? 'is-single' : (count($events) === 2 ? 'is-pair' : 'is-trio');
    echo '<section class="section home-events" aria-labelledby="home-events"><div class="container"><div class="section-head section-head-row home-events-head"><div><p class="kicker">Events</p><h2 id="home-events">On the calendar</h2></div><a class="text-link" href="/events">All events</a></div>';
    echo '<div class="home-events-list ' . $layout . '">';
    foreach ($events as $event) {
        $image = $event['heroImage'] ?: event_image($event);
        $meta = implode(' · ', array_filter([format_event_when($event), implode(', ', array_filter(format_event_place($event)))]));
        echo '<article class="home-event"><a href="/events/' . e($event['slug']) . '"><div class="home-event-media">';
        echo $image !== '' ? '<img src="' . e($image) . '" alt="' . e($event['heroAlt'] ?? '') . '">' : '<span class="event-panel-fallback" aria-hidden="true"></span>';
        echo '</div><div class="home-event-copy">';
        if (!empty($event['category'])) {
            echo '<p class="kicker">' . e($event['category']) . '</p>';
        }
        echo '<h3>' . e($event['title']) . '</h3>';
        if (!empty($event['subtitle'])) {
            echo '<p class="home-event-subtitle">' . e($event['subtitle']) . '</p>';
        }
        if ($meta !== '') {
            echo '<p class="home-event-meta">' . e($meta) . '</p>';
        }
        if (!empty($event['shortDescription'])) {
            echo '<p>' . e(home_excerpt((string) $event['shortDescription'])) . '</p>';
        }
        echo '<span class="text-link">Explore event</span></div></a></article>';
    }
    echo '</div></div></section>';
}
