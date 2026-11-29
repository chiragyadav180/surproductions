<?php

declare(strict_types=1);

function show_home(): void
{
    $site = site_config();
    $json = [
        [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => $site['name'],
            'description' => $site['description'],
            'knowsAbout' => ['Film production', 'Documentary', 'Event production', 'Digital media', 'Communications'],
            'url' => site_origin(),
            'logo' => absolute_url('/brand/sur-logo.png'),
        ],
        [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => $site['name'],
            'description' => $site['description'],
            'url' => site_origin(),
        ],
    ];
    render_public([
        'description' => $site['description'],
        'path' => '/',
        'jsonld' => $json,
    ], static function (): void {
        echo '<article><section class="hero" aria-labelledby="hero-title">';
        echo '<img class="hero-media" src="/images/hero-set.jpg" alt="" fetchpriority="high" decoding="async">';
        echo '<div class="hero-shade" aria-hidden="true"></div><div class="hero-filmstrip" aria-hidden="true"><svg viewBox="0 0 180 420" preserveAspectRatio="xMidYMid slice"><defs><linearGradient id="strip-gold" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#f0c56a"/><stop offset="1" stop-color="#9a6a22"/></linearGradient></defs><rect x="18" y="8" width="144" height="404" rx="10" fill="none" stroke="url(#strip-gold)" stroke-width="6"/><g fill="#080808" stroke="url(#strip-gold)" stroke-width="2">';
        foreach ([28, 62, 96, 130, 164, 198, 232, 266, 300, 334, 368] as $y) {
            echo '<rect x="4" y="' . $y . '" width="18" height="14" rx="3"/><rect x="158" y="' . $y . '" width="18" height="14" rx="3"/>';
        }
        echo '</g></svg></div><div class="container hero-content"><p class="kicker">Film. Media and communication</p><h1 id="hero-title"><span><span>We</span> <span>create.</span></span><span><span>We</span> <span>produce.</span></span><span><span>We</span> <span>inspire.</span></span></h1>';
        echo '<p class="lede">A cinematic studio for films, documentaries, live events, digital campaigns and brand communications — stories made to move people.</p>';
        echo '<div class="hero-actions"><a class="btn btn-gold has-arrow" href="#work">Explore our work</a><a class="btn btn-line has-arrow" href="/contact">Let\'s collaborate</a></div></div></section>';
        render_home_events();
        echo '<section class="section" id="introduction"><div class="container about-grid"><div class="reveal about-media"><img src="/images/about-set.jpg" alt="Cinema camera on a dimly lit film set" loading="lazy" decoding="async"></div><div class="reveal"><p class="kicker">About us</p><h2>Stories told through film, stage and screen.</h2>';
        echo '<p>SUR Productions is a film, media and communications studio. We make commercial and brand films, documentaries, live events, digital campaigns and brand communication — one standard of picture and storytelling across every brief.</p>';
        echo '<p>The work is for organisations that need a story told with craft: on a cinema screen, on a stage, or in a campaign. Picture, pace and message are shaped together, so the finished piece feels considered.</p>';
        echo '<a class="text-link" href="/about">Read our approach</a></div></div></section>';
        echo '<section class="section section-tight" aria-label="Production principles"><div class="container principle-grid">';
        foreach (principles() as $index => $item) {
            echo '<div class="reveal" style="--delay:' . ($index * 60) . 'ms"><article class="principle"><h3>' . e($item['title']) . '</h3><p>' . e($item['text']) . '</p></article></div>';
        }
        echo '</div></section>';
        render_work_showcase('section', true);
        echo '<section class="section section-contact" id="enquire"><div class="container contact-layout"><div><p class="kicker">Contact</p><h2>Let\'s create something extraordinary.</h2><p class="lede">Have a story to tell or a project to bring to life? Let\'s talk.</p></div>';
        render_contact_form();
        echo '</div></section></article>';
    });
}

function show_about(): void
{
    render_public([
        'title' => 'About Us',
        'description' => 'SUR Productions is a film, media, events, digital and communications company. The work is built around stories, craft and a considered finish.',
        'path' => '/about',
    ], static function (): void {
        echo '<article class="about-page">';
        page_hero('About us', 'We believe in the power of stories.', 'A production house for films, documentaries, events, digital work and communications.', '/images/about-set.jpg', 'about-hero');
        echo '<section class="section about-who"><div class="container about-who-grid"><div class="reveal about-who-title"><p class="kicker">The studio</p><h2>Who we are</h2><p class="about-who-lead">Cinema craft, live experience and brand communication under one roof.</p></div>';
        echo '<div class="reveal about-who-copy"><p>SUR Productions is a film, media, events, digital and communications company. The identity is cinematic: pictures with weight, gold used with restraint, and stories built to be remembered.</p>';
        echo '<p>What the studio stands for is already clear. Tell the story properly. Produce it with discipline. Leave the audience with something that holds — on a screen, on a stage, or inside a campaign.</p>';
        echo '<p>The vision is simple. Create work with the craft of cinema and the clarity of communication, whether the piece is a film, a documentary, a live event, a digital series or a brand story.</p></div></div></section>';
        echo '<section class="section about-philosophy"><div class="container about-philosophy-grid"><div class="reveal about-philosophy-media"><img src="/images/portrait-light.jpg" alt="A spotlight falling on a cinema camera in a dark studio" loading="lazy" decoding="async"></div>';
        echo '<div class="reveal about-philosophy-copy"><p class="kicker">Philosophy</p><h2>How a project is approached</h2><p>The same questions lead every production. What should the audience feel? What must they understand? What will still hold up when the lights come up?</p>';
        echo '<p>From the first conversation to the final picture, the work stays close to that purpose. Collaboration is welcome. So is a clear point of view.</p><a class="text-link" href="/contact">Start a conversation</a></div></div></section>';
        echo '<section class="section about-practice"><div class="container"><div class="section-head"><p class="kicker">Practice</p><h2>Four commitments</h2></div><div class="about-principle-grid">';
        foreach (principles() as $index => $item) {
            echo '<article class="about-principle"><span class="about-principle-index">0' . ($index + 1) . '</span><h3>' . e($item['title']) . '</h3><p>' . e($item['text']) . '</p></article>';
        }
        echo '</div></div></section></article>';
    });
}

function show_work(): void
{
    render_public([
        'title' => 'Our Work',
        'description' => 'Films, documentaries, award shows, events, digital campaigns and brand communications from SUR Productions.',
        'path' => '/work',
    ], static function (): void {
        echo '<article>';
        render_work_showcase('page', false);
        echo '</article>';
    });
}

function show_project(string $slug): void
{
    $project = project_by_slug($slug);
    if (!$project) {
        show_not_found();
        return;
    }
    render_public([
        'title' => $project['title'],
        'description' => $project['summary'] . ' Sample layout for SUR Productions.',
        'path' => '/work/' . $project['slug'],
        'image' => $project['image'],
    ], static function () use ($project): void {
        echo '<article>';
        page_hero($project['category'] . ' · Sample', $project['title'], $project['summary'], $project['image']);
        echo '<section class="section"><div class="container prose-grid"><div><p class="kicker">Project</p><h2>The story frame</h2><p class="sample-note">Sample presentation. This is not a published SUR Productions credit. Replace the picture, title and story with verified work when it is ready.</p></div>';
        echo '<div class="prose"><p>' . e($project['description']) . '</p><dl class="meta-list"><div><dt>Category</dt><dd>' . e($project['category']) . '</dd></div><div><dt>Status</dt><dd>Layout sample</dd></div><div><dt>Credits</dt><dd>Credits and collaborators will be listed when a verified project is added.</dd></div></dl></div></div></section>';
        echo '<section class="section" aria-labelledby="gallery-title"><div class="container"><h2 id="gallery-title">Gallery</h2><div class="gallery">';
        foreach ($project['gallery'] as $index => $src) {
            echo '<img src="' . e($src) . '" alt="Sample still ' . ($index + 1) . ' for the ' . e($project['title']) . ' layout" loading="lazy" decoding="async">';
        }
        echo '</div></div></section><section class="section"><div class="container"><div class="section-head section-head-row"><h2>Related samples</h2><a class="text-link" href="/work">All work</a></div><div class="related-grid">';
        $related = array_slice(array_values(array_filter(projects(), static fn ($item) => $item['slug'] !== $project['slug'])), 0, 3);
        foreach ($related as $item) {
            echo '<a class="work-card" href="/work/' . e($item['slug']) . '"><div class="work-card-media"><img src="' . e($item['image']) . '" alt="" loading="lazy" decoding="async"></div><div class="work-card-copy"><p>' . e($item['category']) . '</p><h3>' . e($item['title']) . '</h3></div></a>';
        }
        echo '</div></div></section></article>';
    });
}

function show_services(): void
{
    render_public([
        'title' => 'What We Do',
        'description' => 'SUR Productions works across films, documentaries, events, digital and communications.',
        'path' => '/services',
    ], static function (): void {
        echo '<article>';
        page_hero('What we do', 'Five disciplines. One standard.', 'Films, documentaries, events, digital and communications, produced with a cinematic point of view.');
        echo '<section class="section"><div class="container"><div class="service-list">';
        foreach (services() as $service) {
            echo '<a class="service-row" href="/services/' . e($service['slug']) . '"><div class="service-row-media"><img src="' . e($service['image']) . '" alt="" loading="lazy" decoding="async"></div><div class="service-row-copy"><p class="index">' . e($service['index']) . '</p><h3>' . e($service['title']) . '</h3><p>' . e($service['summary']) . '</p><span class="text-link">View service</span></div></a>';
        }
        echo '</div></div></section></article>';
    });
}

function show_service(string $slug): void
{
    $service = service_by_slug($slug);
    if (!$service) {
        show_not_found();
        return;
    }
    $site = site_config();
    render_public([
        'title' => $service['title'],
        'description' => $service['summary'],
        'path' => '/services/' . $service['slug'],
        'image' => $service['image'],
        'jsonld' => [
            '@context' => 'https://schema.org',
            '@type' => 'Service',
            'name' => $service['title'],
            'description' => $service['summary'],
            'provider' => ['@type' => 'Organization', 'name' => $site['name'], 'url' => site_origin()],
            'url' => absolute_url('/services/' . $service['slug']),
        ],
    ], static function () use ($service): void {
        echo '<article>';
        page_hero($service['index'] . ' — What we do', $service['title'], $service['summary'], $service['image']);
        echo '<section class="section"><div class="container prose-grid"><div><p class="kicker">The work</p><h2>What this covers</h2></div><div class="prose">';
        foreach ($service['paragraphs'] as $paragraph) {
            echo '<p>' . e($paragraph) . '</p>';
        }
        echo '<a class="btn btn-gold" href="/contact">Discuss a project</a></div></div></section>';
        $related = array_values(array_filter(projects(), static fn ($project) => $project['service'] === $service['slug']));
        if ($related) {
            echo '<section class="section"><div class="container"><div class="section-head"><p class="kicker">Presentation</p><h2>How ' . e(strtolower($service['title'])) . ' work will be shown</h2></div><ul class="related-list">';
            foreach ($related as $project) {
                echo '<li><a href="/work/' . e($project['slug']) . '"><span>Sample</span><strong>' . e($project['title']) . '</strong></a></li>';
            }
            echo '</ul></div></section>';
        }
        echo '</article>';
    });
}

function show_events(): void
{
    $events = published_events();
    render_public([
        'title' => 'Events',
        'description' => events_index_description($events),
        'path' => '/events',
        'jsonld' => events_item_list($events),
    ], static function () use ($events): void {
        echo '<article>';
        page_hero('Events', 'Nights, stages and rooms with a point of view.', 'Each event has its own story. What is published here is ready to be seen.');
        echo '<section class="section event-index"><div class="container" data-event-index><div class="event-toolbar"><div class="event-filters" role="toolbar" aria-label="Filter events" data-event-filter>';
        foreach ([['all', 'All'], ['upcoming', 'Upcoming'], ['ongoing', 'Ongoing'], ['completed', 'Completed']] as [$id, $label]) {
            echo '<button type="button" class="' . ($id === 'all' ? 'is-active' : '') . '" data-status="' . $id . '" aria-pressed="' . ($id === 'all' ? 'true' : 'false') . '">' . $label . '</button>';
        }
        echo '</div><p class="event-count">' . count($events) . ' published</p></div>';
        if (!$events) {
            echo '<div class="event-empty"><h2>No published events yet.</h2><p>New events are added in the studio CMS. Each one can carry its own sections, speakers, agenda and images. This page stays empty until an event is published.</p><a class="text-link" href="/contact">Plan an event</a></div>';
        } else {
            $featured = null;
            foreach ($events as $event) {
                if (!empty($event['featured'])) {
                    $featured = $event;
                    break;
                }
            }
            if ($featured) {
                render_event_feature($featured);
            }
            $rest = array_values(array_filter($events, static fn ($event) => !$featured || $event['id'] !== $featured['id']));
            if ($rest) {
                echo '<div class="event-card-grid">';
                foreach ($rest as $event) {
                    render_event_card($event);
                }
                echo '</div>';
            }
            echo '<div class="event-empty" data-event-empty hidden><h2>Nothing in this filter yet.</h2><p>Try another filter. Only published events are listed.</p></div>';
        }
        echo '</div></section></article>';
    });
}

function show_event(string $slug, bool $preview = false): void
{
    $event = $preview ? find_event_by_id($slug) : find_event_by_slug($slug);
    if (!$event || (!$preview && ($event['publicationStatus'] ?? '') !== 'published')) {
        show_not_found();
        return;
    }
    $related = array_slice(array_values(array_filter(published_events(), static fn ($item) => $item['id'] !== $event['id'])), 0, 3);
    $image = $event['heroImage'] ?: ($event['coverImage'] ?: '/images/hero-stage.jpg');
    render_public([
        'title' => event_seo_title($event),
        'description' => event_seo_description($event),
        'path' => '/events/' . $event['slug'],
        'image' => $image,
        'keywords' => (string) ($event['seoKeywords'] ?? ''),
        'jsonld' => event_json_ld($event),
    ], static function () use ($event, $related, $preview): void {
        if ($preview) {
            echo '<p class="event-preview-bar"><span>Preview. This page is not on the public events list until it is published.</span><a href="/cms/admin/events/' . e($event['id']) . '">Back to the editor</a></p>';
        }
        render_event_page($event, $related);
    });
}

function show_clients(): void
{
    render_public([
        'title' => 'Our Clients',
        'description' => 'A reserved client wall for SUR Productions. Logos will be added when they are supplied.',
        'path' => '/clients',
    ], static function (): void {
        echo '<article>';
        page_hero('Our clients', 'The wall is ready.', 'Client marks will sit here in a consistent size. None are shown until the real logos are supplied.');
        echo '<section class="section"><div class="container"><p class="sample-note">These frames are empty on purpose. Add a logo file and a name to the client list when both are confirmed. No organisations have been invented.</p><ul class="logo-grid">';
        for ($index = 1; $index <= 8; $index++) {
            echo '<li class="logo-slot"><span>Logo</span><small>Placeholder ' . str_pad((string) $index, 2, '0', STR_PAD_LEFT) . '</small></li>';
        }
        echo '</ul><p class="section-cta"><a class="btn btn-line" href="/contact">Become a collaborator</a></p></div></section></article>';
    });
}

function contact_errors(array $values): array
{
    $errors = [];
    if (mb_strlen(trim($values['name'])) < 2) {
        $errors['name'] = 'Enter your name.';
    }
    if (!preg_match('/^[^\s@]+@[^\s@]+\.[^\s@]+$/', trim($values['email']))) {
        $errors['email'] = 'Enter a valid email address.';
    }
    if (trim($values['phone']) !== '') {
        $digits = preg_replace('/\D/', '', $values['phone']) ?? '';
        if (strlen($digits) < 8 || strlen($digits) > 15) {
            $errors['phone'] = 'Enter a valid phone number, or leave this blank.';
        }
    }
    if (trim($values['service']) === '') {
        $errors['service'] = 'Choose a service.';
    }
    if (mb_strlen(trim($values['message'])) < 20) {
        $errors['message'] = 'Share a few more details about the project (at least 20 characters).';
    }
    return $errors;
}

function save_enquiry(array $values): void
{
    $file = ROOT . '/data/enquiries.json';
    $data = read_json($file, ['enquiries' => []]);
    array_unshift($data['enquiries'], [
        'id' => create_id(),
        'name' => trim($values['name']),
        'email' => trim($values['email']),
        'phone' => trim($values['phone']),
        'organisation' => trim($values['organisation']),
        'service' => trim($values['service']),
        'message' => trim($values['message']),
        'at' => gmdate('c'),
    ]);
    $data['enquiries'] = array_slice($data['enquiries'], 0, 200);
    write_json($file, $data);
    $to = trim((string) (site_config()['contact_email'] ?? ''));
    if ($to !== '' && filter_var($to, FILTER_VALIDATE_EMAIL)) {
        $body = "Name: {$values['name']}\nEmail: {$values['email']}\nPhone: {$values['phone']}\nOrganisation: {$values['organisation']}\nService: {$values['service']}\n\n{$values['message']}\n";
        @mail($to, 'SUR Productions enquiry from ' . $values['name'], $body, 'Reply-To: ' . $values['email']);
    }
}

function render_contact_form(?array $state = null): void
{
    $state ??= ['values' => ['name' => '', 'email' => '', 'phone' => '', 'organisation' => '', 'service' => '', 'message' => '', 'website' => ''], 'errors' => [], 'status' => '', 'note' => ''];
    $values = $state['values'];
    $errors = $state['errors'];
    echo '<form class="enquiry-form" method="post" action="/contact" novalidate>';
    echo csrf_field();
    echo '<div class="form-grid">';
    $fields = [
        ['name', 'Name', 'text', 'name', true],
        ['email', 'Email', 'email', 'email', true],
        ['phone', 'Phone number', 'tel', 'tel', false],
        ['organisation', 'Company or organisation', 'text', 'organization', false],
    ];
    foreach ($fields as [$name, $label, $type, $auto, $required]) {
        $invalid = isset($errors[$name]) ? ' aria-invalid="true" aria-describedby="err-' . $name . '"' : '';
        echo '<div class="field"><label for="field-' . $name . '">' . e($label);
        if ($required) {
            echo '<span class="sr-only"> required</span>';
        }
        echo '</label><input id="field-' . $name . '" name="' . $name . '" type="' . $type . '" autocomplete="' . $auto . '" maxlength="' . ($name === 'phone' ? '24' : ($name === 'email' ? '120' : '80')) . '" value="' . e($values[$name]) . '"' . $invalid . ($required ? ' required' : '') . '>';
        if (isset($errors[$name])) {
            echo '<p id="err-' . $name . '" class="field-error" role="alert">' . e($errors[$name]) . '</p>';
        }
        echo '</div>';
    }
    echo '<div class="field is-wide"><label for="field-service">Service interested in</label><select id="field-service" name="service"' . (isset($errors['service']) ? ' aria-invalid="true" aria-describedby="err-service"' : '') . ' required><option value="">Select a service</option>';
    foreach (services() as $service) {
        $selected = $values['service'] === $service['title'] ? ' selected' : '';
        echo '<option value="' . e($service['title']) . '"' . $selected . '>' . e($service['title']) . '</option>';
    }
    echo '<option value="General enquiry"' . ($values['service'] === 'General enquiry' ? ' selected' : '') . '>General enquiry</option></select>';
    if (isset($errors['service'])) {
        echo '<p id="err-service" class="field-error" role="alert">' . e($errors['service']) . '</p>';
    }
    echo '</div><div class="field is-wide"><label for="field-message">Project details</label><textarea id="field-message" name="message" rows="6" maxlength="2000"' . (isset($errors['message']) ? ' aria-invalid="true" aria-describedby="err-message"' : '') . ' required>' . e($values['message']) . '</textarea>';
    if (isset($errors['message'])) {
        echo '<p id="err-message" class="field-error" role="alert">' . e($errors['message']) . '</p>';
    }
    echo '</div></div><div class="hp" aria-hidden="true"><label for="field-website">Company website</label><input id="field-website" name="website" tabindex="-1" autocomplete="off" value="' . e($values['website']) . '"></div>';
    echo '<div class="form-actions"><button class="btn btn-gold" type="submit">Submit enquiry</button><p class="form-help">Enquiries are saved for the studio';
    echo trim((string) (site_config()['contact_email'] ?? '')) !== '' ? ' and sent by email.' : '. Add a contact email in the studio settings to also send them by email.';
    echo '</p></div>';
    if ($state['note'] !== '') {
        $class = in_array($state['status'], ['error', 'invalid'], true) ? ' is-error' : '';
        echo '<p class="form-status' . $class . '" role="status">' . e($state['note']) . '</p>';
    }
    echo '</form>';
}

function contact_state(): array
{
    $values = [
        'name' => (string) ($_POST['name'] ?? ''),
        'email' => (string) ($_POST['email'] ?? ''),
        'phone' => (string) ($_POST['phone'] ?? ''),
        'organisation' => (string) ($_POST['organisation'] ?? ''),
        'service' => (string) ($_POST['service'] ?? ''),
        'message' => (string) ($_POST['message'] ?? ''),
        'website' => (string) ($_POST['website'] ?? ''),
    ];
    $state = ['values' => $values, 'errors' => [], 'status' => '', 'note' => ''];
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return $state;
    }
    if (!csrf_ok()) {
        $state['status'] = 'error';
        $state['note'] = 'This form expired. Refresh the page and try again.';
        return $state;
    }
    if (trim($values['website']) !== '') {
        $state['status'] = 'success';
        $state['note'] = 'Thank you. Your enquiry has been received.';
        $state['values'] = ['name' => '', 'email' => '', 'phone' => '', 'organisation' => '', 'service' => '', 'message' => '', 'website' => ''];
        return $state;
    }
    $errors = contact_errors($values);
    if ($errors) {
        $state['errors'] = $errors;
        $state['status'] = 'invalid';
        $state['note'] = 'Please correct the highlighted fields.';
        return $state;
    }
    save_enquiry($values);
    $state['status'] = 'success';
    $state['note'] = 'Thank you. Your enquiry has been sent.';
    $state['values'] = ['name' => '', 'email' => '', 'phone' => '', 'organisation' => '', 'service' => '', 'message' => '', 'website' => ''];
    return $state;
}

function show_contact(): void
{
    $state = contact_state();
    render_public([
        'title' => 'Contact',
        'description' => 'Start a project with SUR Productions. Share your name, email and the story you want to produce.',
        'path' => '/contact',
    ], static function () use ($state): void {
        echo '<article>';
        page_hero('Contact', 'Let\'s create something extraordinary.', 'Have a story to tell or a project to bring to life? Let\'s talk.');
        echo '<section class="section"><div class="container contact-layout"><div class="contact-aside"><h2>Business details</h2><p>Email, phone, WhatsApp and studio location will be added here when they are provided. They are left blank so this page never shows a guessed address or number.</p><h2>What happens next</h2><p>Use the form to send an enquiry. It is saved in the studio CMS';
        echo trim((string) (site_config()['contact_email'] ?? '')) !== '' ? ' and emailed to the studio.' : '. Set a contact email in data/config.php when you also want a copy by email.';
        echo '</p></div>';
        render_contact_form($state);
        echo '</div></section></article>';
    });
}

function show_privacy(): void
{
    render_public([
        'title' => 'Privacy Policy',
        'description' => 'How SUR Productions handles information submitted through this website.',
        'path' => '/privacy',
    ], static function (): void {
        echo '<article>';
        page_hero('Legal', 'Privacy policy');
        echo '<section class="section"><div class="container prose"><p>This page describes how information submitted through the SUR Productions website is handled. It should be reviewed with counsel before the site goes live, and updated if a business address, inbox or analytics tool is added.</p>';
        echo '<h2>What you may submit</h2><p>The enquiry form asks for your name, email, phone number, organisation, the service you are interested in, and project details. Phone number and organisation are optional.</p>';
        echo '<h2>How it is used</h2><p>Those details are used only to reply to an enquiry about a possible project. Submissions are stored for the studio and, when a contact email is configured, sent to that address. This site does not ask you to create an account.</p>';
        echo '<h2>What is not on this site yet</h2><p>No analytics, advertising pixels or third-party chat tools are installed. If that changes, this policy should name them. No business email, phone or location is published because none has been supplied.</p>';
        echo '<h2>Retention</h2><p>Enquiries are kept so the studio can respond and keep a record of the conversation. Remove them from the studio CMS when they are no longer needed.</p></div></section></article>';
    });
}

function show_terms(): void
{
    render_public([
        'title' => 'Terms and Conditions',
        'description' => 'Terms for using the SUR Productions website.',
        'path' => '/terms',
    ], static function (): void {
        echo '<article>';
        page_hero('Legal', 'Terms and conditions');
        echo '<section class="section"><div class="container prose"><p>These terms cover use of the SUR Productions website. Replace them with counsel-approved terms before launch if your jurisdiction or contracts require a fuller agreement.</p>';
        echo '<h2>The website</h2><p>The pages describe the studio’s services and how projects will be presented. Portfolio entries marked as samples are layout demonstrations. They are not client case studies and should not be treated as a record of completed work.</p>';
        echo '<h2>Enquiries</h2><p>Sending the form does not create a contract. A project begins only when both sides agree in writing.</p>';
        echo '<h2>Content</h2><p>The SUR Productions name, logo and original page design belong to the studio. Please do not copy the logo or present sample projects as finished client work.</p></div></section></article>';
    });
}

function show_not_found(): void
{
    http_response_code(404);
    render_public([
        'title' => 'Page not found',
        'description' => 'This page is not part of the SUR Productions website.',
        'path' => '/404',
    ], static function (): void {
        echo '<article class="not-found"><div class="container"><p class="kicker">404</p><h1>Page not found</h1><p class="lede">That address is not part of this site.</p><div class="hero-actions"><a class="btn btn-gold" href="/">Back home</a><a class="btn btn-line" href="/work">View work</a></div></div></article>';
    });
}
