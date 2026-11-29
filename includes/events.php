<?php

declare(strict_types=1);

function event_statuses(): array
{
    return [
        ['value' => 'upcoming', 'label' => 'Upcoming'],
        ['value' => 'ongoing', 'label' => 'Ongoing'],
        ['value' => 'completed', 'label' => 'Completed'],
        ['value' => 'postponed', 'label' => 'Postponed'],
        ['value' => 'cancelled', 'label' => 'Cancelled'],
    ];
}

function publication_statuses(): array
{
    return [
        ['value' => 'draft', 'label' => 'Draft'],
        ['value' => 'published', 'label' => 'Published'],
        ['value' => 'archived', 'label' => 'Archived'],
    ];
}

function date_statuses(): array
{
    return [
        ['value' => 'unset', 'label' => 'Not set'],
        ['value' => 'tentative', 'label' => 'Tentative'],
        ['value' => 'confirmed', 'label' => 'Confirmed'],
    ];
}

function confirmations(): array
{
    return [
        ['value' => 'proposed', 'label' => 'Proposed'],
        ['value' => 'awaiting', 'label' => 'Awaiting confirmation'],
        ['value' => 'confirmed', 'label' => 'Confirmed'],
        ['value' => 'cancelled', 'label' => 'Cancelled'],
    ];
}

function schedule_statuses(): array
{
    return [
        ['value' => 'indicative', 'label' => 'Indicative'],
        ['value' => 'final', 'label' => 'Final'],
    ];
}

function registration_statuses(): array
{
    return [
        ['value' => 'hidden', 'label' => 'No public registration'],
        ['value' => 'coming-soon', 'label' => 'Coming soon'],
        ['value' => 'open', 'label' => 'Open'],
        ['value' => 'closed', 'label' => 'Closed'],
    ];
}

function venue_statuses(): array
{
    return [
        ['value' => 'unset', 'label' => 'Not labelled'],
        ['value' => 'proposed', 'label' => 'Proposed'],
        ['value' => 'confirmed', 'label' => 'Confirmed'],
    ];
}

function section_placements(): array
{
    return [
        ['value' => 'opening', 'label' => 'Opening, before speakers'],
        ['value' => 'after-speakers', 'label' => 'After speakers'],
        ['value' => 'after-experiences', 'label' => 'After experiences'],
    ];
}

function page_blocks(): array
{
    return [
        ['key' => 'story', 'label' => 'Sections'],
        ['key' => 'highlights', 'label' => 'Highlights'],
        ['key' => 'speakers', 'label' => 'Speakers and guests'],
        ['key' => 'agenda', 'label' => 'Agenda'],
        ['key' => 'zones', 'label' => 'Experience zones'],
        ['key' => 'audience', 'label' => 'Audience'],
        ['key' => 'benefits', 'label' => 'Benefits and outcomes'],
        ['key' => 'media', 'label' => 'Media and communications'],
        ['key' => 'gallery', 'label' => 'Gallery'],
        ['key' => 'cta', 'label' => 'Registration and enquiry'],
    ];
}

function label_for(array $list, string $value): string
{
    foreach ($list as $item) {
        if (($item['value'] ?? '') === $value) {
            return (string) $item['label'];
        }
    }
    return '';
}

function one_of(mixed $value, array $allowed, string $fallback): string
{
    $value = (string) $value;
    return in_array($value, $allowed, true) ? $value : $fallback;
}

function values_of(array $list): array
{
    return array_map(static fn ($item) => $item['value'], $list);
}

function safe_url(mixed $value): string
{
    $raw = trim((string) $value);
    if ($raw === '' || str_contains($raw, '..')) {
        return '';
    }
    if (str_starts_with($raw, '/uploads/') || str_starts_with($raw, '/images/events/') || str_starts_with($raw, '/images/')) {
        return mb_substr($raw, 0, 240);
    }
    if (preg_match('#^https?://#i', $raw)) {
        return mb_substr($raw, 0, 400);
    }
    return '';
}

function keep_id(mixed $value): string
{
    $id = (string) $value;
    return preg_match('/^[a-zA-Z0-9-]{8,80}$/', $id) ? $id : create_id();
}

function blank_event(): array
{
    return [
        'id' => '',
        'title' => '',
        'subtitle' => '',
        'slug' => '',
        'category' => '',
        'shortDescription' => '',
        'description' => '',
        'tagline' => '',
        'presentedBy' => '',
        'formatLabel' => '',
        'attendanceText' => '',
        'venueStatus' => 'unset',
        'disclaimer' => '',
        'seoTitle' => '',
        'seoDescription' => '',
        'seoKeywords' => '',
        'speakersTitle' => '',
        'speakersNote' => '',
        'zonesTitle' => '',
        'zonesIntro' => '',
        'eventStatus' => 'upcoming',
        'publicationStatus' => 'draft',
        'featured' => false,
        'homepage' => false,
        'startDate' => '',
        'endDate' => '',
        'startTime' => '',
        'endTime' => '',
        'dateStatus' => 'unset',
        'tentativeDateText' => '',
        'timezone' => '',
        'venue' => '',
        'city' => '',
        'state' => '',
        'country' => '',
        'address' => '',
        'mapsUrl' => '',
        'heroImage' => '',
        'heroAlt' => '',
        'coverImage' => '',
        'thumbnail' => '',
        'videoUrl' => '',
        'gallery' => [],
        'sections' => [],
        'highlights' => [],
        'speakers' => [],
        'sessions' => [],
        'scheduleStatus' => 'indicative',
        'scheduleNote' => '',
        'zones' => [],
        'audiences' => [],
        'benefits' => [],
        'registrationUrl' => '',
        'ticketUrl' => '',
        'enquiryUrl' => '',
        'ctaText' => '',
        'ctaVisible' => false,
        'registrationStatus' => 'hidden',
        'media' => ['before' => '', 'during' => '', 'after' => '', 'coverage' => '', 'press' => '', 'social' => []],
        'pageBlocks' => array_map(static fn ($item) => ['key' => $item['key'], 'visible' => true], page_blocks()),
    ];
}

function normalize_blocks(mixed $input): array
{
    $incoming = is_array($input) ? $input : [];
    $seen = [];
    $ordered = [];
    $allowed = array_column(page_blocks(), 'key');
    foreach ($incoming as $item) {
        if (!is_array($item)) {
            continue;
        }
        $key = (string) ($item['key'] ?? '');
        if (!in_array($key, $allowed, true) || isset($seen[$key])) {
            continue;
        }
        $seen[$key] = true;
        $ordered[] = ['key' => $key, 'visible' => ($item['visible'] ?? true) !== false && ($item['visible'] ?? '') !== '0' && ($item['visible'] ?? '') !== ''];
    }
    foreach (page_blocks() as $block) {
        if (!isset($seen[$block['key']])) {
            $ordered[] = ['key' => $block['key'], 'visible' => true];
        }
    }
    return $ordered;
}

function list_of(mixed $value, int $max, callable $map): array
{
    if (!is_array($value)) {
        return [];
    }
    $items = array_slice(array_values($value), 0, $max);
    $out = [];
    foreach ($items as $index => $item) {
        $out[] = $map(is_array($item) ? $item : [], $index);
    }
    return $out;
}

function normalize_event(array $source): array
{
    $title = clip_text((string) ($source['title'] ?? ''), 180);
    if ($title === '') {
        return ['error' => 'Add an event title.'];
    }
    $event = [
        'title' => $title,
        'subtitle' => clip_text((string) ($source['subtitle'] ?? ''), 240),
        'slug' => slugify((string) (($source['slug'] ?? '') !== '' ? $source['slug'] : $title)),
        'category' => clip_text((string) ($source['category'] ?? ''), 80),
        'shortDescription' => clip_block((string) ($source['shortDescription'] ?? ''), 400),
        'description' => clip_block((string) ($source['description'] ?? ''), 6000),
        'tagline' => clip_text((string) ($source['tagline'] ?? ''), 220),
        'presentedBy' => clip_text((string) ($source['presentedBy'] ?? ''), 400),
        'formatLabel' => clip_text((string) ($source['formatLabel'] ?? ''), 160),
        'attendanceText' => clip_text((string) ($source['attendanceText'] ?? ''), 240),
        'venueStatus' => one_of($source['venueStatus'] ?? '', values_of(venue_statuses()), 'unset'),
        'disclaimer' => clip_block((string) ($source['disclaimer'] ?? ''), 800),
        'seoTitle' => clip_text((string) ($source['seoTitle'] ?? ''), 180),
        'seoDescription' => clip_text((string) ($source['seoDescription'] ?? ''), 320),
        'seoKeywords' => clip_text((string) ($source['seoKeywords'] ?? ''), 300),
        'speakersTitle' => clip_text((string) ($source['speakersTitle'] ?? ''), 160),
        'speakersNote' => clip_text((string) ($source['speakersNote'] ?? ''), 320),
        'zonesTitle' => clip_text((string) ($source['zonesTitle'] ?? ''), 160),
        'zonesIntro' => clip_text((string) ($source['zonesIntro'] ?? ''), 400),
        'eventStatus' => one_of($source['eventStatus'] ?? '', values_of(event_statuses()), 'upcoming'),
        'publicationStatus' => one_of($source['publicationStatus'] ?? '', values_of(publication_statuses()), 'draft'),
        'featured' => !empty($source['featured']),
        'homepage' => !empty($source['homepage']),
        'startDate' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($source['startDate'] ?? '')) ? $source['startDate'] : '',
        'endDate' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($source['endDate'] ?? '')) ? $source['endDate'] : '',
        'startTime' => preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string) ($source['startTime'] ?? '')) ? $source['startTime'] : '',
        'endTime' => preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string) ($source['endTime'] ?? '')) ? $source['endTime'] : '',
        'dateStatus' => one_of($source['dateStatus'] ?? '', values_of(date_statuses()), 'unset'),
        'tentativeDateText' => clip_text((string) ($source['tentativeDateText'] ?? ''), 160),
        'timezone' => clip_text((string) ($source['timezone'] ?? ''), 80),
        'venue' => clip_text((string) ($source['venue'] ?? ''), 180),
        'city' => clip_text((string) ($source['city'] ?? ''), 80),
        'state' => clip_text((string) ($source['state'] ?? ''), 80),
        'country' => clip_text((string) ($source['country'] ?? ''), 80),
        'address' => clip_block((string) ($source['address'] ?? ''), 300),
        'mapsUrl' => safe_url($source['mapsUrl'] ?? ''),
        'heroImage' => safe_url($source['heroImage'] ?? ''),
        'heroAlt' => clip_text((string) ($source['heroAlt'] ?? ''), 180),
        'coverImage' => safe_url($source['coverImage'] ?? ''),
        'thumbnail' => safe_url($source['thumbnail'] ?? ''),
        'videoUrl' => safe_url($source['videoUrl'] ?? ''),
        'gallery' => array_values(array_filter(list_of($source['gallery'] ?? [], 24, static function ($item) {
            return [
                'id' => keep_id($item['id'] ?? ''),
                'url' => safe_url($item['url'] ?? ''),
                'alt' => clip_text((string) ($item['alt'] ?? ''), 180),
                'caption' => clip_text((string) ($item['caption'] ?? ''), 180),
                'credit' => clip_text((string) ($item['credit'] ?? ''), 120),
            ];
        }), static fn ($item) => $item['url'] !== '')),
        'sections' => list_of($source['sections'] ?? [], 30, static function ($item) {
            return [
                'id' => keep_id($item['id'] ?? ''),
                'heading' => clip_text((string) ($item['heading'] ?? ''), 160),
                'subtitle' => clip_text((string) ($item['subtitle'] ?? ''), 200),
                'body' => clip_block((string) ($item['body'] ?? ''), 4000),
                'image' => safe_url($item['image'] ?? ''),
                'imageAlt' => clip_text((string) ($item['imageAlt'] ?? ''), 180),
                'icon' => clip_text((string) ($item['icon'] ?? ''), 40),
                'placement' => one_of($item['placement'] ?? '', values_of(section_placements()), 'opening'),
                'visible' => ($item['visible'] ?? true) !== false && ($item['visible'] ?? '') !== '0',
            ];
        }),
        'highlights' => list_of($source['highlights'] ?? [], 24, static function ($item) {
            return [
                'id' => keep_id($item['id'] ?? ''),
                'title' => clip_text((string) ($item['title'] ?? ''), 120),
                'description' => clip_block((string) ($item['description'] ?? ''), 600),
                'image' => safe_url($item['image'] ?? ''),
            ];
        }),
        'speakers' => list_of($source['speakers'] ?? [], 40, static function ($item) {
            return [
                'id' => keep_id($item['id'] ?? ''),
                'name' => clip_text((string) ($item['name'] ?? ''), 120),
                'designation' => clip_text((string) ($item['designation'] ?? ''), 160),
                'bio' => clip_block((string) ($item['bio'] ?? ''), 1200),
                'photo' => safe_url($item['photo'] ?? ''),
                'sessionTitle' => clip_text((string) ($item['sessionTitle'] ?? ''), 160),
                'category' => clip_text((string) ($item['category'] ?? ''), 80),
                'confirmation' => one_of($item['confirmation'] ?? '', values_of(confirmations()), 'proposed'),
            ];
        }),
        'sessions' => list_of($source['sessions'] ?? [], 40, static function ($item) {
            return [
                'id' => keep_id($item['id'] ?? ''),
                'title' => clip_text((string) ($item['title'] ?? ''), 160),
                'category' => clip_text((string) ($item['category'] ?? ''), 80),
                'description' => clip_block((string) ($item['description'] ?? ''), 800),
                'startTime' => clip_text((string) ($item['startTime'] ?? ''), 40),
                'endTime' => clip_text((string) ($item['endTime'] ?? ''), 40),
                'stage' => clip_text((string) ($item['stage'] ?? ''), 80),
                'speakers' => clip_text((string) ($item['speakers'] ?? ''), 200),
                'confirmation' => one_of($item['confirmation'] ?? '', values_of(confirmations()), 'proposed'),
            ];
        }),
        'scheduleStatus' => one_of($source['scheduleStatus'] ?? '', values_of(schedule_statuses()), 'indicative'),
        'scheduleNote' => clip_text((string) ($source['scheduleNote'] ?? ''), 240),
        'zones' => list_of($source['zones'] ?? [], 24, static function ($item) {
            return [
                'id' => keep_id($item['id'] ?? ''),
                'title' => clip_text((string) ($item['title'] ?? ''), 120),
                'description' => clip_block((string) ($item['description'] ?? ''), 600),
                'image' => safe_url($item['image'] ?? ''),
                'category' => clip_text((string) ($item['category'] ?? ''), 80),
            ];
        }),
        'audiences' => array_values(array_filter(list_of($source['audiences'] ?? [], 24, static function ($item) {
            return [
                'id' => keep_id($item['id'] ?? ''),
                'label' => clip_text((string) ($item['label'] ?? ''), 80),
            ];
        }), static fn ($item) => $item['label'] !== '')),
        'benefits' => list_of($source['benefits'] ?? [], 16, static function ($item) {
            return [
                'id' => keep_id($item['id'] ?? ''),
                'title' => clip_text((string) ($item['title'] ?? ''), 120),
                'description' => clip_block((string) ($item['description'] ?? ''), 500),
            ];
        }),
        'registrationUrl' => safe_url($source['registrationUrl'] ?? ''),
        'ticketUrl' => safe_url($source['ticketUrl'] ?? ''),
        'enquiryUrl' => safe_url($source['enquiryUrl'] ?? ''),
        'ctaText' => clip_text((string) ($source['ctaText'] ?? ''), 80),
        'ctaVisible' => !empty($source['ctaVisible']),
        'registrationStatus' => one_of($source['registrationStatus'] ?? '', values_of(registration_statuses()), 'hidden'),
        'media' => [
            'before' => clip_block((string) ($source['media']['before'] ?? ''), 800),
            'during' => clip_block((string) ($source['media']['during'] ?? ''), 800),
            'after' => clip_block((string) ($source['media']['after'] ?? ''), 800),
            'coverage' => clip_block((string) ($source['media']['coverage'] ?? ''), 800),
            'press' => clip_block((string) ($source['media']['press'] ?? ''), 800),
            'social' => array_values(array_filter(list_of($source['media']['social'] ?? [], 8, static function ($item) {
                return [
                    'id' => keep_id($item['id'] ?? ''),
                    'label' => clip_text((string) ($item['label'] ?? ''), 40),
                    'url' => safe_url($item['url'] ?? ''),
                ];
            }), static fn ($item) => $item['url'] !== '')),
        ],
        'pageBlocks' => normalize_blocks($source['pageBlocks'] ?? []),
    ];
    if ($event['slug'] === '') {
        return ['error' => 'Add a title that can become a page address.'];
    }
    return ['event' => $event];
}

function events_file(): string
{
    return ROOT . '/data/events.json';
}

function load_store(): array
{
    $data = read_json(events_file(), ['events' => []]);
    $data['events'] = is_array($data['events'] ?? null) ? $data['events'] : [];
    return $data;
}

function save_store(array $data): void
{
    write_json(events_file(), ['events' => array_values($data['events'] ?? [])]);
}

function all_events(): array
{
    return load_store()['events'];
}

function unique_slug(array $events, string $slug, string $id): string
{
    $base = $slug !== '' ? $slug : 'event';
    $next = $base;
    $count = 2;
    $taken = static function (string $candidate) use ($events, $id): bool {
        foreach ($events as $event) {
            if (($event['slug'] ?? '') === $candidate && ($event['id'] ?? '') !== $id) {
                return true;
            }
        }
        return false;
    };
    while ($taken($next)) {
        $next = $base . '-' . $count++;
    }
    return $next;
}

function find_event_by_id(string $id): ?array
{
    foreach (all_events() as $event) {
        if (($event['id'] ?? '') === $id) {
            return $event;
        }
    }
    return null;
}

function find_event_by_slug(string $slug): ?array
{
    foreach (all_events() as $event) {
        if (($event['slug'] ?? '') === $slug) {
            return $event;
        }
    }
    return null;
}

function published_events(): array
{
    $events = array_values(array_filter(all_events(), static fn ($event) => ($event['publicationStatus'] ?? '') === 'published'));
    usort($events, static function ($a, $b) {
        $featured = (int) !empty($b['featured']) <=> (int) !empty($a['featured']);
        if ($featured !== 0) {
            return $featured;
        }
        return strcmp((string) ($a['startDate'] ?? ''), (string) ($b['startDate'] ?? ''));
    });
    return $events;
}

function format_iso_date(string $iso): string
{
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $iso, $match)) {
        return '';
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $iso, new DateTimeZone('UTC'));
    return $date ? $date->format('j F Y') : '';
}

function format_event_when(array $event): string
{
    if (($event['dateStatus'] ?? '') === 'tentative') {
        return (string) ($event['tentativeDateText'] ?? '') !== '' ? $event['tentativeDateText'] : 'Date to be confirmed';
    }
    if (($event['dateStatus'] ?? '') !== 'confirmed' || empty($event['startDate'])) {
        return '';
    }
    $start = format_iso_date((string) $event['startDate']);
    if (!empty($event['endDate']) && $event['endDate'] !== $event['startDate']) {
        return $start . ' – ' . format_iso_date((string) $event['endDate']);
    }
    return $start;
}

function format_event_place(array $event): array
{
    $venue = '';
    if (!empty($event['venue'])) {
        $venue = ($event['venueStatus'] ?? '') === 'proposed' ? $event['venue'] . ' (proposed)' : $event['venue'];
    }
    $locality = implode(', ', array_filter([$event['city'] ?? '', $event['state'] ?? '', $event['country'] ?? '']));
    return array_values(array_filter([$venue, $locality]));
}

function event_image(array $event): string
{
    return (string) ($event['thumbnail'] ?: $event['coverImage'] ?: $event['heroImage'] ?: '');
}

function block_has_content(array $event, string $key): bool
{
    $some = static function (array $items, callable $test): bool {
        foreach ($items as $item) {
            if ($test($item)) {
                return true;
            }
        }
        return false;
    };
    return match ($key) {
        'story' => $some($event['sections'] ?? [], static fn ($item) => ($item['visible'] ?? true) !== false && (($item['heading'] ?? '') || ($item['body'] ?? '') || ($item['image'] ?? ''))),
        'highlights' => $some($event['highlights'] ?? [], static fn ($item) => ($item['title'] ?? '') || ($item['description'] ?? '')),
        'speakers' => $some($event['speakers'] ?? [], static fn ($item) => ($item['name'] ?? '') !== ''),
        'agenda' => $some($event['sessions'] ?? [], static fn ($item) => ($item['title'] ?? '') !== ''),
        'zones' => $some($event['zones'] ?? [], static fn ($item) => ($item['title'] ?? '') || ($item['description'] ?? '')),
        'audience' => $some($event['audiences'] ?? [], static fn ($item) => ($item['label'] ?? '') !== ''),
        'benefits' => $some($event['benefits'] ?? [], static fn ($item) => ($item['title'] ?? '') || ($item['description'] ?? '')),
        'media' => (bool) (($event['media']['before'] ?? '') || ($event['media']['during'] ?? '') || ($event['media']['after'] ?? '') || ($event['media']['coverage'] ?? '') || ($event['media']['press'] ?? '') || count($event['media']['social'] ?? [])),
        'gallery' => $some($event['gallery'] ?? [], static fn ($item) => ($item['url'] ?? '') !== ''),
        'cta' => !empty($event['ctaVisible']) && (($event['ctaText'] ?? '') || ($event['registrationUrl'] ?? '') || ($event['ticketUrl'] ?? '') || ($event['enquiryUrl'] ?? '')),
        default => false,
    };
}

function visible_page_blocks(array $event): array
{
    $blocks = [];
    foreach ($event['pageBlocks'] ?? [] as $block) {
        if (($block['visible'] ?? true) === false) {
            continue;
        }
        if (!block_has_content($event, (string) ($block['key'] ?? ''))) {
            continue;
        }
        $blocks[] = $block;
    }
    return $blocks;
}

function save_uploaded_image(string $field): string
{
    if (empty($_FILES[$field]) || !is_array($_FILES[$field]) || (int) ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return '';
    }
    $file = $_FILES[$field];
    if ((int) $file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload failed.');
    }
    if ((int) $file['size'] > 4 * 1024 * 1024) {
        throw new RuntimeException('Images need to be 4 MB or smaller.');
    }
    $info = @getimagesize((string) $file['tmp_name']);
    $type = is_array($info) ? (int) ($info[2] ?? 0) : 0;
    $ext = match ($type) {
        IMAGETYPE_JPEG => '.jpg',
        IMAGETYPE_PNG => '.png',
        IMAGETYPE_WEBP => '.webp',
        IMAGETYPE_GIF => '.gif',
        default => '',
    };
    if ($ext === '') {
        throw new RuntimeException('Upload a JPG, PNG, WEBP or GIF image.');
    }
    $name = time() . '-' . bin2hex(random_bytes(4)) . $ext;
    $dest = ROOT . '/uploads/' . $name;
    if (!is_dir(ROOT . '/uploads')) {
        mkdir(ROOT . '/uploads', 0755, true);
    }
    if (!move_uploaded_file((string) $file['tmp_name'], $dest)) {
        throw new RuntimeException('Upload failed.');
    }
    return '/uploads/' . $name;
}

function apply_named_upload(array &$event, string $field, string $key): void
{
    $url = save_uploaded_image($field);
    if ($url !== '') {
        $event[$key] = $url;
    }
}
