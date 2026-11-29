<?php

declare(strict_types=1);

function cms_dispatch(string $rest): void
{
    if ($rest === 'login') {
        cms_login();
        return;
    }
    if ($rest === 'logout') {
        cms_logout();
        return;
    }
    require_admin();
    if ($rest === '' || $rest === 'index.php') {
        cms_overview();
        return;
    }
    if ($rest === 'events') {
        cms_events();
        return;
    }
    if ($rest === 'events/new') {
        cms_editor(null);
        return;
    }
    if (preg_match('#^events/([A-Za-z0-9-]+)$#', $rest, $match)) {
        cms_editor($match[1]);
        return;
    }
    if ($rest === 'enquiries') {
        cms_enquiries();
        return;
    }
    if ($rest === 'settings') {
        cms_settings();
        return;
    }
    http_response_code(404);
    cms_shell('overview', static function (): void {
        echo '<h1>Page not found</h1>';
    });
}

function cms_login(): void
{
    if (current_admin()) {
        redirect('/cms/admin');
    }
    $error = '';
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        $attempts = $_SESSION['login_attempts'] ?? [];
        $attempts = array_values(array_filter($attempts, static fn ($time) => time() - (int) $time < 900));
        if (count($attempts) >= 8) {
            $error = 'Too many attempts. Wait a few minutes and try again.';
        } elseif (!csrf_ok()) {
            $error = 'This form expired. Refresh the page and try again.';
        } else {
            $email = strtolower(trim((string) ($_POST['email'] ?? '')));
            $password = (string) ($_POST['password'] ?? '');
            $users = read_json(ROOT . '/data/users.json', ['users' => []])['users'] ?? [];
            $matched = null;
            foreach ($users as $user) {
                if (strtolower((string) ($user['email'] ?? '')) === $email && password_verify($password, (string) ($user['passwordHash'] ?? ''))) {
                    $matched = $user;
                    break;
                }
            }
            if (!$matched) {
                $attempts[] = time();
                $_SESSION['login_attempts'] = $attempts;
                $error = 'Those details do not match an administrator account.';
            } else {
                $_SESSION['login_attempts'] = [];
                $_SESSION['admin'] = ['email' => $matched['email'], 'exp' => time() + 60 * 60 * 12];
                session_regenerate_id(true);
                redirect('/cms/admin');
            }
        }
    }
    render_head(['title' => 'Studio CMS', 'description' => 'Sign in to the SUR Productions studio.', 'path' => '/cms/admin/login', 'cms' => true]);
    echo '<main class="cms-login"><form class="cms-login-card" method="post">';
    echo csrf_field();
    echo '<p class="kicker">SUR Productions</p><h1>Studio CMS</h1><p>Sign in to publish events. The public site and search files update when you save.</p>';
    echo '<label>Email<input type="email" name="email" autocomplete="username" required value="' . e($_POST['email'] ?? '') . '"></label>';
    echo '<label>Password<input type="password" name="password" autocomplete="current-password" required></label>';
    if ($error !== '') {
        echo '<p class="cms-error">' . e($error) . '</p>';
    }
    echo '<button class="btn btn-gold" type="submit">Sign in</button><a href="/">Back to the website</a></form></main></body></html>';
}

function cms_logout(): void
{
    $_SESSION = [];
    session_destroy();
    redirect('/cms/admin/login');
}

function cms_shell(string $active, callable $body): void
{
    $admin = current_admin();
    render_head(['title' => 'Studio CMS', 'description' => 'SUR Productions content studio.', 'path' => '/cms/admin', 'cms' => true]);
    $unread = unread_enquiry_count();
    echo '<div class="cms-shell"><aside class="cms-side"><a class="cms-brand" href="/">SUR<span>Productions</span></a><nav aria-label="CMS">';
    foreach (['overview' => ['/cms/admin', 'Overview'], 'events' => ['/cms/admin/events', 'Events'], 'enquiries' => ['/cms/admin/enquiries', 'Enquiries'], 'settings' => ['/cms/admin/settings', 'Settings']] as $key => [$href, $label]) {
        $badge = $key === 'enquiries' && $unread > 0 ? '<span class="cms-nav-count">' . $unread . '</span>' : '';
        echo '<a class="' . ($active === $key ? 'is-active' : '') . '" href="' . $href . '">' . $label . $badge . '</a>';
    }
    echo '</nav><div class="cms-side-foot"><p>' . e($admin['email'] ?? '') . '</p><a href="/cms/admin/logout">Log out</a></div></aside><div class="cms-main"><div class="cms-main-inner">';
    if ($unread > 0 && $active !== 'enquiries') {
        $word = $unread === 1 ? 'enquiry' : 'enquiries';
        echo '<a class="cms-alert" href="/cms/admin/enquiries"><strong>' . $unread . ' new ' . $word . '</strong><span>Open Enquiries to read ' . ($unread === 1 ? 'it' : 'them') . '.</span></a>';
    }
    $body();
    echo '</div></div></div><script src="/assets/js/cms.js"></script></body></html>';
}

function cms_overview(): void
{
    $events = all_events();
    usort($events, static fn ($a, $b) => strcmp((string) ($b['updatedAt'] ?? ''), (string) ($a['updatedAt'] ?? '')));
    $recent = array_slice($events, 0, 6);
    $cards = [
        ['Events', count($events)],
        ['Published', count(array_filter($events, static fn ($event) => ($event['publicationStatus'] ?? '') === 'published'))],
        ['Drafts', count(array_filter($events, static fn ($event) => ($event['publicationStatus'] ?? '') === 'draft'))],
        ['Archived', count(array_filter($events, static fn ($event) => ($event['publicationStatus'] ?? '') === 'archived'))],
        ['Upcoming', count(array_filter($events, static fn ($event) => ($event['eventStatus'] ?? '') === 'upcoming'))],
    ];
    cms_shell('overview', static function () use ($cards, $recent): void {
        echo '<header class="cms-page-head"><div><p class="kicker">Overview</p><h1>Content studio</h1><p>Create as many events as you need. Each event keeps its own sections and page.</p></div><a class="btn btn-gold" href="/cms/admin/events/new">Create event</a></header>';
        echo '<div class="cms-stats">';
        foreach ($cards as [$label, $value]) {
            echo '<article><strong>' . (int) $value . '</strong><span>' . e($label) . '</span></article>';
        }
        echo '</div><section class="cms-panel"><h2>Recently updated</h2>';
        if (!$recent) {
            echo '<p>No events yet.</p>';
        }
        echo '<ul class="cms-recent">';
        foreach ($recent as $event) {
            echo '<li><a href="/cms/admin/events/' . e($event['id']) . '">' . e($event['title']) . '</a><span>' . e(label_for(publication_statuses(), (string) ($event['publicationStatus'] ?? ''))) . '</span></li>';
        }
        echo '</ul></section>';
    });
}

function cms_events(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        if (!csrf_ok()) {
            redirect('/cms/admin/events');
        }
        $id = (string) ($_POST['id'] ?? '');
        $action = (string) ($_POST['action'] ?? '');
        $store = load_store();
        if ($action === 'delete') {
            $store['events'] = array_values(array_filter($store['events'], static fn ($event) => ($event['id'] ?? '') !== $id));
            save_store($store);
        }
        if ($action === 'duplicate') {
            foreach ($store['events'] as $event) {
                if (($event['id'] ?? '') !== $id) {
                    continue;
                }
                $copy = $event;
                $copy['id'] = create_id();
                $copy['title'] = mb_substr($event['title'] . ' copy', 0, 180);
                $copy['slug'] = unique_slug($store['events'], ($event['slug'] ?? 'event') . '-copy', '');
                $copy['publicationStatus'] = 'draft';
                $copy['featured'] = false;
                $copy['homepage'] = false;
                $copy['createdAt'] = gmdate('c');
                $copy['updatedAt'] = gmdate('c');
                $store['events'][] = $copy;
                save_store($store);
                redirect('/cms/admin/events/' . rawurlencode($copy['id']));
            }
        }
        redirect('/cms/admin/events');
    }
    $events = all_events();
    usort($events, static fn ($a, $b) => strcmp((string) ($b['updatedAt'] ?? ''), (string) ($a['updatedAt'] ?? '')));
    cms_shell('events', static function () use ($events): void {
        echo '<header class="cms-page-head"><div><p class="kicker">Events</p><h1>All events</h1><p>One design, many events. Nothing here is locked to a single show.</p></div><a class="btn btn-gold" href="/cms/admin/events/new">Create event</a></header>';
        if (!$events) {
            echo '<div class="cms-panel"><h2>Start with a blank event</h2><p>Add a title, then only the sections that event needs. Publish when it is ready.</p></div>';
            return;
        }
        echo '<div class="cms-table-wrap"><table class="cms-table"><thead><tr><th>Event</th><th>When</th><th>Status</th><th>Visibility</th><th></th></tr></thead><tbody>';
        foreach ($events as $event) {
            echo '<tr><td><a href="/cms/admin/events/' . e($event['id']) . '">' . e($event['title']) . '</a><small>' . e($event['category'] ?: 'Uncategorised') . '</small></td>';
            echo '<td>' . e(format_event_when($event) ?: 'Date not set') . '</td>';
            echo '<td>' . e(label_for(event_statuses(), (string) ($event['eventStatus'] ?? ''))) . '</td>';
            echo '<td>' . e(label_for(publication_statuses(), (string) ($event['publicationStatus'] ?? ''))) . '</td>';
            echo '<td class="cms-row-actions"><a href="/cms/admin/events/' . e($event['id']) . '">Edit</a>';
            echo '<form method="post">' . csrf_field() . '<input type="hidden" name="id" value="' . e($event['id']) . '"><button type="submit" name="action" value="duplicate">Duplicate</button></form>';
            echo '<form method="post" onsubmit="return confirm(\'Delete this event? This cannot be undone.\')">' . csrf_field() . '<input type="hidden" name="id" value="' . e($event['id']) . '"><button type="submit" name="action" value="delete">Delete</button></form>';
            echo '</td></tr>';
        }
        echo '</tbody></table></div>';
    });
}

function save_file_slot(array $bucket, int|string $index): string
{
    $error = $bucket['error'][$index] ?? UPLOAD_ERR_NO_FILE;
    if ((int) $error === UPLOAD_ERR_NO_FILE) {
        return '';
    }
    $_FILES['__slot'] = [
        'name' => $bucket['name'][$index] ?? '',
        'type' => $bucket['type'][$index] ?? '',
        'tmp_name' => $bucket['tmp_name'][$index] ?? '',
        'error' => $error,
        'size' => $bucket['size'][$index] ?? 0,
    ];
    return save_uploaded_image('__slot');
}

function absorb_uploads(array $source): array
{
    foreach (['file_hero' => 'heroImage', 'file_cover' => 'coverImage', 'file_thumb' => 'thumbnail'] as $field => $key) {
        $url = save_uploaded_image($field);
        if ($url !== '') {
            $source[$key] = $url;
        }
    }
    foreach (['sections' => 'image', 'highlights' => 'image', 'speakers' => 'photo', 'zones' => 'image', 'gallery' => 'url'] as $list => $key) {
        $bucket = $_FILES[$list . '_file'] ?? null;
        if (!is_array($bucket) || !is_array($source[$list] ?? null)) {
            continue;
        }
        foreach ($source[$list] as $index => $item) {
            if (!is_array($item)) {
                continue;
            }
            $url = save_file_slot($bucket, $index);
            if ($url !== '') {
                $source[$list][$index][$key] = $url;
            }
        }
    }
    return $source;
}

function prune_rows(array $source): array
{
    $keep = static function (mixed $rows, callable $test): array {
        return array_values(array_filter(is_array($rows) ? $rows : [], $test));
    };
    $source['sections'] = $keep($source['sections'] ?? [], static fn ($item) => trim((string) (($item['heading'] ?? '') . ($item['subtitle'] ?? '') . ($item['body'] ?? '') . ($item['image'] ?? ''))) !== '');
    $source['highlights'] = $keep($source['highlights'] ?? [], static fn ($item) => trim((string) (($item['title'] ?? '') . ($item['description'] ?? '') . ($item['image'] ?? ''))) !== '');
    $source['speakers'] = $keep($source['speakers'] ?? [], static fn ($item) => trim((string) ($item['name'] ?? '')) !== '');
    $source['sessions'] = $keep($source['sessions'] ?? [], static fn ($item) => trim((string) ($item['title'] ?? '')) !== '');
    $source['zones'] = $keep($source['zones'] ?? [], static fn ($item) => trim((string) (($item['title'] ?? '') . ($item['description'] ?? '') . ($item['image'] ?? ''))) !== '');
    $source['audiences'] = $keep($source['audiences'] ?? [], static fn ($item) => trim((string) ($item['label'] ?? '')) !== '');
    $source['benefits'] = $keep($source['benefits'] ?? [], static fn ($item) => trim((string) (($item['title'] ?? '') . ($item['description'] ?? ''))) !== '');
    $source['gallery'] = $keep($source['gallery'] ?? [], static fn ($item) => trim((string) ($item['url'] ?? '')) !== '');
    if (isset($source['media']) && is_array($source['media'])) {
        $source['media']['social'] = $keep($source['media']['social'] ?? [], static fn ($item) => trim((string) ($item['url'] ?? '')) !== '');
    }
    return $source;
}

function cms_editor(?string $id): void
{
    $existing = $id ? find_event_by_id($id) : null;
    if ($id && !$existing) {
        redirect('/cms/admin/events');
    }
    $error = '';
    $event = $existing ?: blank_event();
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        if (!csrf_ok()) {
            $error = 'This form expired. Refresh the page and try again.';
        } else {
            try {
                $posted = prune_rows(absorb_uploads($_POST));
                $normalized = normalize_event($posted);
                if (isset($normalized['error'])) {
                    $error = $normalized['error'];
                    $event = array_replace_recursive(blank_event(), $posted);
                } else {
                    $store = load_store();
                    $saved = $normalized['event'];
                    $previous = $existing;
                    $saved['id'] = $previous['id'] ?? create_id();
                    $saved['slug'] = unique_slug($store['events'], $saved['slug'], $saved['id']);
                    $saved['createdAt'] = $previous['createdAt'] ?? gmdate('c');
                    $saved['updatedAt'] = gmdate('c');
                    $replaced = false;
                    foreach ($store['events'] as $index => $item) {
                        if (($item['id'] ?? '') === $saved['id']) {
                            $store['events'][$index] = $saved;
                            $replaced = true;
                        }
                    }
                    if (!$replaced) {
                        $store['events'][] = $saved;
                    }
                    save_store($store);
                    redirect('/cms/admin/events/' . rawurlencode($saved['id']) . '?saved=1');
                }
            } catch (RuntimeException $exception) {
                $error = $exception->getMessage();
            }
        }
    }
    $savedNote = isset($_GET['saved']);
    cms_shell('events', static function () use ($event, $error, $savedNote, $id): void {
        cms_render_editor($event, $error, $savedNote, $id);
    });
}

function cms_input(string $name, string $label, string $value, string $type = 'text', string $hint = '', bool $wide = false): void
{
    echo '<label class="cms-field' . ($wide ? ' cms-field-wide' : '') . '"><span>' . e($label) . '</span>';
    if ($type === 'area') {
        echo '<textarea name="' . e($name) . '" rows="4">' . e($value) . '</textarea>';
    } else {
        echo '<input type="' . e($type) . '" name="' . e($name) . '" value="' . e($value) . '">';
    }
    if ($hint !== '') {
        echo '<small>' . e($hint) . '</small>';
    }
    echo '</label>';
}

function cms_select(string $name, string $label, string $value, array $options): void
{
    echo '<label class="cms-field"><span>' . e($label) . '</span><select name="' . e($name) . '">';
    foreach ($options as $option) {
        echo '<option value="' . e($option['value']) . '"' . ($option['value'] === $value ? ' selected' : '') . '>' . e($option['label']) . '</option>';
    }
    echo '</select></label>';
}

function cms_check(string $name, string $label, bool $checked): void
{
    echo '<label class="cms-check"><input type="checkbox" name="' . e($name) . '" value="1"' . ($checked ? ' checked' : '') . '> ' . e($label) . '</label>';
}

function cms_image(string $name, string $fileName, string $label, string $value): void
{
    echo '<label class="cms-field"><span>' . e($label) . '</span>';
    if ($value !== '') {
        echo '<img class="cms-thumb" src="' . e($value) . '" alt="">';
    }
    echo '<input type="text" name="' . e($name) . '" value="' . e($value) . '" placeholder="/uploads/ or https://">';
    echo '<input type="file" name="' . e($fileName) . '" accept="image/jpeg,image/png,image/webp,image/gif">';
    echo '</label>';
}

function cms_repeat(string $name, string $title, array $items, array $blank, callable $fields): void
{
    $rows = array_values($items);
    $rows[] = $blank;
    echo '<div class="cms-repeat" data-repeat="' . e($name) . '">';
    foreach ($rows as $index => $item) {
        echo '<div class="cms-repeat-item" data-item><header><strong>' . e($title) . '</strong><span><button type="button" data-move="up">Up</button><button type="button" data-move="down">Down</button><button type="button" data-remove>Remove</button></span></header><div class="cms-grid">';
        $fields($name, $index, $item);
        echo '</div></div>';
    }
    echo '</div><button class="cms-add" type="button" data-add="' . e($name) . '">Add ' . e(strtolower($title)) . '</button>';
    echo '<template id="tpl-' . e($name) . '"><div class="cms-repeat-item" data-item><header><strong>' . e($title) . '</strong><span><button type="button" data-move="up">Up</button><button type="button" data-move="down">Down</button><button type="button" data-remove>Remove</button></span></header><div class="cms-grid">';
    $fields($name, 0, $blank);
    echo '</div></div></template>';
}

function cms_render_editor(array $event, string $error, bool $savedNote, ?string $id): void
{
    $event = array_replace_recursive(blank_event(), $event);
    echo '<form class="cms-editor" method="post" enctype="multipart/form-data" data-cms-editor>';
    echo csrf_field();
    echo '<header class="cms-page-head"><div><p class="kicker">Event editor</p><h1>' . e($event['title'] ?: 'New event') . '</h1><p>Use this for any event. Add only the sections that belong to it.</p></div><div class="cms-head-actions">';
    if ($id) {
        echo '<a class="btn btn-line" href="/events/preview/' . e($id) . '" target="_blank" rel="noreferrer">Preview</a>';
    }
    echo '<button class="btn btn-gold" type="submit">Save</button></div></header>';
    if ($error !== '') {
        echo '<p class="cms-error">' . e($error) . '</p>';
    }
    if ($savedNote) {
        echo '<p class="cms-ok">Saved. Published events are on the website, and the sitemap is updated.</p>';
    }

    echo '<section class="cms-panel"><h2>Basic information</h2><div class="cms-grid">';
    cms_input('title', 'Title', (string) $event['title']);
    cms_input('subtitle', 'Subtitle', (string) $event['subtitle']);
    cms_input('slug', 'Page address', (string) $event['slug'], 'text', 'Letters, numbers and hyphens. Leave it to follow the title on a new event.');
    cms_input('category', 'Category', (string) $event['category'], 'text', 'Festival, award show, screening, corporate — your words.');
    cms_select('eventStatus', 'Event status', (string) $event['eventStatus'], event_statuses());
    cms_select('publicationStatus', 'Publication', (string) $event['publicationStatus'], publication_statuses());
    echo '</div>';
    cms_input('shortDescription', 'Short description', (string) $event['shortDescription'], 'area', '', true);
    cms_input('description', 'Full description', (string) $event['description'], 'area', '', true);
    cms_input('tagline', 'Tagline', (string) $event['tagline'], 'text', '', true);
    cms_input('presentedBy', 'Organising credit', (string) $event['presentedBy'], 'area', 'Use the approved sentence. Do not add a government role that has not been confirmed in writing.', true);
    cms_input('disclaimer', 'Closing note', (string) $event['disclaimer'], 'area', 'Shown at the end of the page. Keep unconfirmed details marked as proposed.', true);
    echo '<div class="cms-grid">';
    cms_input('seoTitle', 'SEO title', (string) $event['seoTitle'], 'text', 'Leave blank to use the automatic title.');
    cms_input('seoKeywords', 'SEO keywords', (string) $event['seoKeywords']);
    echo '</div>';
    cms_input('seoDescription', 'SEO description', (string) $event['seoDescription'], 'area', 'Leave blank to build one from the short description.', true);
    echo '<div class="cms-checks">';
    cms_check('featured', 'Featured on the events page', !empty($event['featured']));
    cms_check('homepage', 'Show on the homepage', !empty($event['homepage']));
    echo '</div></section>';

    echo '<section class="cms-panel"><h2>Date and location</h2><p class="cms-note">Keep the date and venue labelled as proposed until they are formally locked.</p><div class="cms-grid">';
    cms_select('dateStatus', 'Date status', (string) $event['dateStatus'], date_statuses());
    cms_input('tentativeDateText', 'Tentative date text', (string) $event['tentativeDateText'], 'text', 'Example: 20 December 2026, proposed');
    cms_input('startDate', 'Start date', (string) $event['startDate'], 'date');
    cms_input('endDate', 'End date', (string) $event['endDate'], 'date');
    cms_input('startTime', 'Start time', (string) $event['startTime'], 'time');
    cms_input('endTime', 'End time', (string) $event['endTime'], 'time');
    cms_input('timezone', 'Timezone', (string) $event['timezone']);
    cms_input('venue', 'Venue', (string) $event['venue']);
    cms_select('venueStatus', 'Venue status', (string) ($event['venueStatus'] ?: 'unset'), venue_statuses());
    cms_input('formatLabel', 'Format', (string) $event['formatLabel'], 'text', 'Example: One-day conclave and experience festival');
    cms_input('attendanceText', 'Expected gathering', (string) $event['attendanceText']);
    cms_input('city', 'City', (string) $event['city']);
    cms_input('state', 'State', (string) $event['state']);
    cms_input('country', 'Country', (string) $event['country']);
    cms_input('mapsUrl', 'Map link', (string) $event['mapsUrl']);
    echo '</div>';
    cms_input('address', 'Address', (string) $event['address'], 'area', '', true);
    echo '</section>';

    echo '<section class="cms-panel"><h2>Images</h2><div class="cms-grid">';
    cms_image('heroImage', 'file_hero', 'Hero image', (string) $event['heroImage']);
    cms_input('heroAlt', 'Hero alt text', (string) $event['heroAlt']);
    cms_image('coverImage', 'file_cover', 'Cover image', (string) $event['coverImage']);
    cms_image('thumbnail', 'file_thumb', 'Thumbnail', (string) $event['thumbnail']);
    cms_input('videoUrl', 'Video link', (string) $event['videoUrl']);
    echo '</div>';
    echo '<h3>Gallery</h3>';
    cms_repeat('gallery', 'Image', $event['gallery'] ?? [], ['id' => '', 'url' => '', 'alt' => '', 'caption' => '', 'credit' => ''], static function ($name, $index, $item): void {
        echo '<input type="hidden" name="' . $name . '[' . $index . '][id]" value="' . e($item['id'] ?? '') . '">';
        cms_image($name . '[' . $index . '][url]', $name . '_file[' . $index . ']', 'Image', (string) ($item['url'] ?? ''));
        cms_input($name . '[' . $index . '][alt]', 'Alt text', (string) ($item['alt'] ?? ''));
        cms_input($name . '[' . $index . '][caption]', 'Caption', (string) ($item['caption'] ?? ''));
        cms_input($name . '[' . $index . '][credit]', 'Credit', (string) ($item['credit'] ?? ''));
    });
    echo '</section>';

    echo '<section class="cms-panel"><h2>Sections</h2>';
    cms_repeat('sections', 'Section', $event['sections'] ?? [], ['id' => '', 'heading' => '', 'subtitle' => '', 'body' => '', 'image' => '', 'imageAlt' => '', 'icon' => '', 'placement' => 'opening', 'visible' => true], static function ($name, $index, $item): void {
        $prefix = $name . '[' . $index . ']';
        echo '<input type="hidden" name="' . $prefix . '[id]" value="' . e($item['id'] ?? '') . '">';
        cms_input($prefix . '[heading]', 'Heading', (string) ($item['heading'] ?? ''));
        cms_input($prefix . '[subtitle]', 'Subtitle', (string) ($item['subtitle'] ?? ''));
        cms_input($prefix . '[icon]', 'Label', (string) ($item['icon'] ?? ''), 'text', 'Short kicker, optional.');
        cms_select($prefix . '[placement]', 'Placement', (string) ($item['placement'] ?? 'opening'), section_placements());
        cms_input($prefix . '[body]', 'Description', (string) ($item['body'] ?? ''), 'area', '', true);
        cms_image($prefix . '[image]', 'sections_file[' . $index . ']', 'Image', (string) ($item['image'] ?? ''));
        cms_input($prefix . '[imageAlt]', 'Image alt text', (string) ($item['imageAlt'] ?? ''));
        echo '<input type="hidden" name="' . $prefix . '[visible]" value="0">';
        cms_check($prefix . '[visible]', 'Visible', ($item['visible'] ?? true) !== false);
    });
    echo '</section>';

    echo '<section class="cms-panel"><h2>Highlights</h2>';
    cms_repeat('highlights', 'Highlight', $event['highlights'] ?? [], ['id' => '', 'title' => '', 'description' => '', 'image' => ''], static function ($name, $index, $item): void {
        $prefix = $name . '[' . $index . ']';
        echo '<input type="hidden" name="' . $prefix . '[id]" value="' . e($item['id'] ?? '') . '">';
        cms_input($prefix . '[title]', 'Title', (string) ($item['title'] ?? ''));
        cms_input($prefix . '[description]', 'Description', (string) ($item['description'] ?? ''), 'area', '', true);
        cms_image($prefix . '[image]', 'highlights_file[' . $index . ']', 'Image', (string) ($item['image'] ?? ''));
    });
    echo '</section>';

    echo '<section class="cms-panel"><h2>Speakers and guests</h2><div class="cms-grid">';
    cms_input('speakersTitle', 'Section heading', (string) $event['speakersTitle'], 'text', 'Leave blank for the standard heading.');
    cms_input('speakersNote', 'Confirmation note', (string) $event['speakersNote'], 'text', 'Shown when a speaker is still proposed.');
    echo '</div>';
    cms_repeat('speakers', 'Person', $event['speakers'] ?? [], ['id' => '', 'name' => '', 'designation' => '', 'bio' => '', 'photo' => '', 'sessionTitle' => '', 'category' => '', 'confirmation' => 'proposed'], static function ($name, $index, $item): void {
        $prefix = $name . '[' . $index . ']';
        echo '<input type="hidden" name="' . $prefix . '[id]" value="' . e($item['id'] ?? '') . '">';
        cms_input($prefix . '[name]', 'Name', (string) ($item['name'] ?? ''));
        cms_input($prefix . '[designation]', 'Designation', (string) ($item['designation'] ?? ''));
        cms_input($prefix . '[sessionTitle]', 'Session title', (string) ($item['sessionTitle'] ?? ''));
        cms_input($prefix . '[category]', 'Category', (string) ($item['category'] ?? ''));
        cms_select($prefix . '[confirmation]', 'Confirmation', (string) ($item['confirmation'] ?? 'proposed'), confirmations());
        cms_image($prefix . '[photo]', 'speakers_file[' . $index . ']', 'Photograph', (string) ($item['photo'] ?? ''));
        cms_input($prefix . '[bio]', 'Biography', (string) ($item['bio'] ?? ''), 'area', '', true);
    });
    echo '</section>';

    echo '<section class="cms-panel"><h2>Agenda</h2><div class="cms-grid">';
    cms_select('scheduleStatus', 'Schedule status', (string) $event['scheduleStatus'], schedule_statuses());
    cms_input('scheduleNote', 'Schedule note', (string) $event['scheduleNote']);
    echo '</div>';
    cms_repeat('sessions', 'Session', $event['sessions'] ?? [], ['id' => '', 'title' => '', 'category' => '', 'description' => '', 'startTime' => '', 'endTime' => '', 'stage' => '', 'speakers' => '', 'confirmation' => 'proposed'], static function ($name, $index, $item): void {
        $prefix = $name . '[' . $index . ']';
        echo '<input type="hidden" name="' . $prefix . '[id]" value="' . e($item['id'] ?? '') . '">';
        cms_input($prefix . '[title]', 'Title', (string) ($item['title'] ?? ''));
        cms_input($prefix . '[category]', 'Category', (string) ($item['category'] ?? ''));
        cms_input($prefix . '[startTime]', 'Start', (string) ($item['startTime'] ?? ''), 'text', 'Free text, such as 12:00 PM');
        cms_input($prefix . '[endTime]', 'End', (string) ($item['endTime'] ?? ''));
        cms_input($prefix . '[stage]', 'Stage or room', (string) ($item['stage'] ?? ''));
        cms_input($prefix . '[speakers]', 'Related speakers', (string) ($item['speakers'] ?? ''));
        cms_select($prefix . '[confirmation]', 'Confirmation', (string) ($item['confirmation'] ?? 'proposed'), confirmations());
        cms_input($prefix . '[description]', 'Description', (string) ($item['description'] ?? ''), 'area', '', true);
    });
    echo '</section>';

    echo '<section class="cms-panel"><h2>Experience zones</h2>';
    cms_input('zonesTitle', 'Section heading', (string) $event['zonesTitle'], 'text', 'Leave blank to title this block Experiences.', true);
    cms_input('zonesIntro', 'Introduction', (string) $event['zonesIntro'], 'area', '', true);
    cms_repeat('zones', 'Zone', $event['zones'] ?? [], ['id' => '', 'title' => '', 'description' => '', 'image' => '', 'category' => ''], static function ($name, $index, $item): void {
        $prefix = $name . '[' . $index . ']';
        echo '<input type="hidden" name="' . $prefix . '[id]" value="' . e($item['id'] ?? '') . '">';
        cms_input($prefix . '[title]', 'Title', (string) ($item['title'] ?? ''));
        cms_input($prefix . '[category]', 'Category', (string) ($item['category'] ?? ''));
        cms_input($prefix . '[description]', 'Description', (string) ($item['description'] ?? ''), 'area', '', true);
        cms_image($prefix . '[image]', 'zones_file[' . $index . ']', 'Image', (string) ($item['image'] ?? ''));
    });
    echo '</section>';

    echo '<section class="cms-panel"><h2>Audience</h2>';
    cms_repeat('audiences', 'Audience', $event['audiences'] ?? [], ['id' => '', 'label' => ''], static function ($name, $index, $item): void {
        echo '<input type="hidden" name="' . $name . '[' . $index . '][id]" value="' . e($item['id'] ?? '') . '">';
        cms_input($name . '[' . $index . '][label]', 'Label', (string) ($item['label'] ?? ''), 'text', '', true);
    });
    echo '</section>';

    echo '<section class="cms-panel"><h2>Benefits and outcomes</h2>';
    cms_repeat('benefits', 'Benefit', $event['benefits'] ?? [], ['id' => '', 'title' => '', 'description' => ''], static function ($name, $index, $item): void {
        $prefix = $name . '[' . $index . ']';
        echo '<input type="hidden" name="' . $prefix . '[id]" value="' . e($item['id'] ?? '') . '">';
        cms_input($prefix . '[title]', 'Title', (string) ($item['title'] ?? ''));
        cms_input($prefix . '[description]', 'Description', (string) ($item['description'] ?? ''), 'area', '', true);
    });
    echo '</section>';

    echo '<section class="cms-panel"><h2>Media and communications</h2>';
    foreach (['before' => 'Before the event', 'during' => 'During the event', 'after' => 'After the event', 'coverage' => 'Media coverage', 'press' => 'Press'] as $key => $label) {
        cms_input('media[' . $key . ']', $label, (string) ($event['media'][$key] ?? ''), 'area', '', true);
    }
    cms_repeat('media[social]', 'Social link', $event['media']['social'] ?? [], ['id' => '', 'label' => '', 'url' => ''], static function ($name, $index, $item): void {
        $prefix = $name . '[' . $index . ']';
        echo '<input type="hidden" name="' . $prefix . '[id]" value="' . e($item['id'] ?? '') . '">';
        cms_input($prefix . '[label]', 'Label', (string) ($item['label'] ?? ''));
        cms_input($prefix . '[url]', 'URL', (string) ($item['url'] ?? ''));
    });
    echo '</section>';

    echo '<section class="cms-panel"><h2>Registration and enquiry</h2><p class="cms-note">Leave the links empty until audience registration, sponsorship, exhibition and media channels are actually active.</p><div class="cms-grid">';
    cms_select('registrationStatus', 'Registration status', (string) $event['registrationStatus'], registration_statuses());
    cms_input('ctaText', 'Button text', (string) $event['ctaText']);
    cms_input('registrationUrl', 'Registration URL', (string) $event['registrationUrl']);
    cms_input('ticketUrl', 'Ticket URL', (string) $event['ticketUrl']);
    cms_input('enquiryUrl', 'Enquiry URL', (string) $event['enquiryUrl']);
    echo '</div>';
    cms_check('ctaVisible', 'Show the call to action', !empty($event['ctaVisible']));
    echo '</section>';

    echo '<section class="cms-panel"><h2>Page order</h2><p class="cms-note">Hide a block or move it. Blocks with no content never appear on the public page.</p><ol class="cms-order" data-order>';
    foreach ($event['pageBlocks'] as $index => $block) {
        $label = $block['key'];
        foreach (page_blocks() as $known) {
            if ($known['key'] === $block['key']) {
                $label = $known['label'];
            }
        }
        echo '<li data-order-item><label><input type="hidden" name="pageBlocks[' . $index . '][key]" value="' . e($block['key']) . '"><input type="hidden" name="pageBlocks[' . $index . '][visible]" value="0"><input type="checkbox" name="pageBlocks[' . $index . '][visible]" value="1"' . (!empty($block['visible']) ? ' checked' : '') . '> ' . e($label) . '</label><span><button type="button" data-move="up">Up</button><button type="button" data-move="down">Down</button></span></li>';
    }
    echo '</ol></section>';

    echo '<div class="cms-savebar"><button class="btn btn-gold" type="submit">Save</button>';
    if ($id) {
        echo '<a href="/events/' . e($event['slug']) . '" target="_blank" rel="noreferrer">Open public page</a>';
    }
    echo '</div></form>';
}

function unread_enquiry_count(): int
{
    $data = read_json(ROOT . '/data/enquiries.json', ['enquiries' => []]);
    $count = 0;
    foreach ($data['enquiries'] ?? [] as $item) {
        if (($item['read'] ?? true) === false) {
            $count++;
        }
    }
    return $count;
}

function cms_enquiries(): void
{
    $file = ROOT . '/data/enquiries.json';
    $data = read_json($file, ['enquiries' => []]);
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && csrf_ok()) {
        $id = (string) ($_POST['id'] ?? '');
        if (($_POST['action'] ?? '') === 'delete') {
            $data['enquiries'] = array_values(array_filter($data['enquiries'] ?? [], static fn ($item) => ($item['id'] ?? '') !== $id));
            write_json($file, $data);
        }
        redirect('/cms/admin/enquiries');
    }
    $fresh = [];
    $data['enquiries'] = array_values($data['enquiries'] ?? []);
    foreach ($data['enquiries'] as &$item) {
        if (($item['read'] ?? true) === false) {
            $fresh[(string) ($item['id'] ?? '')] = true;
            $item['read'] = true;
        }
    }
    unset($item);
    if ($fresh) {
        write_json($file, $data);
    }
    $items = $data['enquiries'] ?? [];
    cms_shell('enquiries', static function () use ($items, $fresh): void {
        $count = count($fresh);
        echo '<header class="cms-page-head"><div><p class="kicker">Enquiries</p><h1>Contact form</h1><p>Messages sent from the website are stored here.</p></div></header>';
        if ($count > 0) {
            $word = $count === 1 ? 'enquiry is' : 'enquiries are';
            echo '<p class="cms-ok">' . $count . ' new ' . $word . ' marked below.</p>';
        }
        if (!$items) {
            echo '<div class="cms-panel"><p>No enquiries yet.</p></div>';
            return;
        }
        foreach ($items as $item) {
            $isNew = isset($fresh[(string) ($item['id'] ?? '')]);
            echo '<article class="cms-panel' . ($isNew ? ' is-new' : '') . '"><h2>' . e($item['name'] ?? 'Enquiry');
            if ($isNew) {
                echo ' <span class="cms-new">New</span>';
            }
            echo '</h2>';
            echo '<p>' . e($item['email'] ?? '') . ($item['phone'] ?? '' ? ' · ' . e($item['phone']) : '') . '</p>';
            echo '<p>' . e($item['organisation'] ?? '') . ($item['service'] ?? '' ? ' · ' . e($item['service']) : '') . '</p>';
            echo '<p>' . nl2br(e($item['message'] ?? '')) . '</p><p class="cms-note">' . e($item['at'] ?? '') . '</p>';
            echo '<form method="post">' . csrf_field() . '<input type="hidden" name="id" value="' . e($item['id'] ?? '') . '"><button type="submit" name="action" value="delete">Delete</button></form></article>';
        }
    });
}

function cms_settings(): void
{
    $settings = read_json(ROOT . '/data/settings.json', ['contact_email' => '', 'social' => []]);
    $note = '';
    $error = '';
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        if (!csrf_ok()) {
            $error = 'This form expired. Refresh the page and try again.';
        } elseif (($_POST['action'] ?? '') === 'password') {
            $current = (string) ($_POST['current_password'] ?? '');
            $next = (string) ($_POST['new_password'] ?? '');
            $users = read_json(ROOT . '/data/users.json', ['users' => []]);
            $email = strtolower((string) (current_admin()['email'] ?? ''));
            $updated = false;
            foreach ($users['users'] as &$user) {
                if (strtolower((string) $user['email']) !== $email) {
                    continue;
                }
                if (!password_verify($current, (string) $user['passwordHash'])) {
                    $error = 'The current password does not match.';
                    break;
                }
                if (strlen($next) < 10) {
                    $error = 'Use a new password of at least 10 characters.';
                    break;
                }
                $user['passwordHash'] = password_hash($next, PASSWORD_DEFAULT);
                $updated = true;
            }
            unset($user);
            if ($updated && $error === '') {
                write_json(ROOT . '/data/users.json', $users);
                $note = 'Password updated.';
            }
        } else {
            $settings['contact_email'] = trim((string) ($_POST['contact_email'] ?? ''));
            $settings['social'] = [
                'Instagram' => trim((string) ($_POST['instagram'] ?? '')),
                'Facebook' => trim((string) ($_POST['facebook'] ?? '')),
                'YouTube' => trim((string) ($_POST['youtube'] ?? '')),
                'LinkedIn' => trim((string) ($_POST['linkedin'] ?? '')),
            ];
            write_json(ROOT . '/data/settings.json', $settings);
            $note = 'Settings saved.';
        }
    }
    $social = $settings['social'] ?? [];
    cms_shell('settings', static function () use ($settings, $social, $note, $error): void {
        echo '<header class="cms-page-head"><div><p class="kicker">Settings</p><h1>Studio settings</h1><p>Contact delivery and the footer social links.</p></div></header>';
        if ($note !== '') {
            echo '<p class="cms-ok">' . e($note) . '</p>';
        }
        if ($error !== '') {
            echo '<p class="cms-error">' . e($error) . '</p>';
        }
        echo '<form class="cms-panel" method="post"><h2>Public contact</h2>' . csrf_field();
        cms_input('contact_email', 'Enquiry email', (string) ($settings['contact_email'] ?? ''), 'email', 'Leave blank to store enquiries here without sending email.', true);
        cms_input('instagram', 'Instagram URL', (string) ($social['Instagram'] ?? ''), 'url', '', true);
        cms_input('facebook', 'Facebook URL', (string) ($social['Facebook'] ?? ''), 'url', '', true);
        cms_input('youtube', 'YouTube URL', (string) ($social['YouTube'] ?? ''), 'url', '', true);
        cms_input('linkedin', 'LinkedIn URL', (string) ($social['LinkedIn'] ?? ''), 'url', '', true);
        echo '<button class="btn btn-gold" type="submit">Save settings</button></form>';
        echo '<form class="cms-panel" method="post"><h2>Password</h2>' . csrf_field() . '<input type="hidden" name="action" value="password">';
        cms_input('current_password', 'Current password', '', 'password', '', true);
        cms_input('new_password', 'New password', '', 'password', 'At least 10 characters.', true);
        echo '<button class="btn btn-gold" type="submit">Update password</button></form>';
    });
}
