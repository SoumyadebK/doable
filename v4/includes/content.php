<?php

/**
 * Default site content (mirrors the live site) + load/merge/save from the DB.
 * The admin Content editor overrides any of these values; until then the
 * defaults render so the site looks identical out of the box.
 */
//require_once __DIR__ . '/db.php';

function default_content(): array
{
    $content = [
        'general' => [
            'companyName' => 'Doable LLC',
            'footerTagline' => 'Enterprise-level software designed for private and class-based businesses. Reclaim your time and focus on what you love.',
        ],
        'hero' => [
            'badge' => 'The Future of Business Management',
            'titleLine1' => 'Run Your Business',
            'titleLine2' => '',
            'titleHighlight' => 'Effortlessly',
            'subheadline' => 'Enterprise-grade software designed for private and class-based businesses.',
            'subheadline2' => 'Scheduling. Payments. Marketing. All in one beautiful platform.',
            'primaryCta' => 'Book a 20-Minute Walkthrough',
            'secondaryCta' => 'Watch Overview',
            'overviewVideoUrl' => 'https://youtu.be/ZF4vGOAxUjw',
            'trustIndicators' => [],
        ],
        'features' => [
            'badge' => 'Powerful Features',
            'title' => 'Everything you need,',
            'titleHighlight' => "nothing you don't",
            'subtitle' => 'Built specifically for service businesses like yours. Available today unless marked as planned.',
            'items' => [
                ['icon' => '📅', 'title' => 'Smart Scheduling', 'description' => 'Booking that syncs calendars, prevents conflicts, and sends instant confirmations.', 'badge' => ''],
                ['icon' => '👥', 'title' => 'Client Management', 'description' => 'Complete profiles with attendance history, preferences, and communication logs in one view.', 'badge' => ''],
                ['icon' => '💳', 'title' => 'Seamless Payments', 'description' => 'Accept cards and process payments through Stripe, Square, Clover, and Authorize.net — with recurring billing and automatic reminders.', 'badge' => ''],
                ['icon' => '✉️', 'title' => 'Email Marketing', 'description' => 'Beautiful campaigns, automated sequences, and personalized messages that convert.', 'badge' => ''],
                ['icon' => '📊', 'title' => 'Business Analytics', 'description' => 'Real-time dashboards showing revenue trends, client retention, and growth opportunities.', 'badge' => ''],
                ['icon' => '📱', 'title' => 'Client Login Portal', 'description' => 'Clients can log in to book, pay, and manage their account online.', 'badge' => ''],
                ['icon' => '🔔', 'title' => 'SMS Notifications', 'description' => 'Automated appointment reminders.', 'badge' => ''],
                ['icon' => '📋', 'title' => 'Class Management', 'description' => 'Schedule classes, manage capacity, track attendance, and handle waitlists effortlessly.', 'badge' => ''],
                ['icon' => '🎫', 'title' => 'Membership Plans', 'description' => 'Create flexible tiers, packages, and subscription plans that grow with your clients.', 'badge' => ''],
                ['icon' => '🎯', 'title' => 'Lead Management', 'description' => 'Track prospects, automate follow-ups, and convert more inquiries into paying clients.', 'badge' => ''],
                ['icon' => '💰', 'title' => 'Accounting Integration', 'description' => 'Sync with QuickBooks and Xero.', 'badge' => 'Planned'],
                ['icon' => '📲', 'title' => 'iOS & Android Apps', 'description' => 'Native mobile apps for clients.', 'badge' => 'Planned'],
            ],
        ],
        'industries' => [
            'badge' => 'Built For You',
            'title' => 'Designed for',
            'titleHighlight' => 'your industry',
            'subtitle' => 'Whether you run a dance studio, yoga space, gym, or martial arts school, DOable adapts to your unique needs.',
            'items' => [
                ['emoji' => '💃', 'title' => 'Dance Studios', 'description' => 'Private lessons, group classes, recitals, and student progression tracking.', 'features' => ['Recital management', 'Progress tracking', 'Costume inventory']],
                ['emoji' => '🧘', 'title' => 'Yoga Studios', 'description' => 'Class schedules, membership passes, and mindful client communication.', 'features' => ['Drop-in classes', 'Retreat booking', 'Teacher scheduling']],
                ['emoji' => '💪', 'title' => 'Personal Trainers', 'description' => 'Session booking, progress photos, workout plans, and automated billing.', 'features' => ['Goal tracking', 'Nutrition logs', 'Package deals']],
                ['emoji' => '🥋', 'title' => 'Martial Arts', 'description' => 'Rank progression, class scheduling, and family account handling.', 'features' => ['Rank tracking', 'Sparring logs', 'Attendance tracking']],
            ],
        ],
        'testimonials' => [
            'badge' => 'Success Stories',
            'title' => 'Loved by business',
            'titleHighlight' => 'owners',
            'subtitle' => '',
            // Hidden until testimonials with written evidence and customer permission are provided.
            'items' => [],
        ],
        'pricing' => [
            'badge' => 'Simple Pricing',
            'title' => 'Invest in your',
            'titleHighlight' => 'growth',
            'subtitle' => 'One simple plan. See it in a 20-minute walkthrough.',
            'trialBanner' => '',
            'guaranteeText' => '',
            'plans' => [
                [
                    'name' => 'Standard',
                    'priceMonthly' => '249',
                    'priceAnnual' => '249',
                    'description' => 'Everything you need to run and grow your business.',
                    'popular' => true,
                    'features' => [
                        'Smart scheduling & calendar',
                        'Client & class management',
                        'Payment processing & recurring billing',
                        'Email & SMS marketing',
                        'Automated reminders & automations',
                        'Advanced analytics & reports',
                        'Lead management CRM',
                        'Unlimited clients',
                        'Priority support',
                    ],
                ],
            ],
        ],
        'cta' => [
            'title' => 'Ready to transform',
            'titleHighlight' => 'your business?',
            'subtitle' => 'See how DOable works for your business in a 20-minute walkthrough.',
            'buttonText' => 'Book a 20-Minute Walkthrough',
            'tagline' => 'Because your business should work for you, not the other way around.',
            'benefits' => [
                ['text' => 'Cancel anytime, no contracts'],
            ],
        ],
        'contact' => [
            'badge' => 'Get in Touch',
            'title' => "Let's grow your business together",
            'subtitle' => 'Request a 20-minute walkthrough and we will contact you to confirm a time.',
            'email' => 'demo@doable.net',
            'location' => 'United States',
            'businessTypes' => ['Dance School', 'Martial Arts School', 'Gymnasium', 'Music Academy', 'Yoga Studio', 'Personal Training', 'Other'],
        ],
    ];
    $design = json_decode(file_get_contents(__DIR__ . '/design-content.json'), true);
    return deep_merge($content, $design);
}

/** Recursively merge stored overrides over defaults. */
function deep_merge(array $base, array $over): array
{
    foreach ($over as $k => $v) {
        if (
            is_array($v) && isset($base[$k]) && is_array($base[$k])
            && array_keys($v) !== range(0, count($v) - 1)
        ) {
            // associative array -> merge recursively
            $base[$k] = deep_merge($base[$k], $v);
        } else {
            // scalar or list -> overwrite wholesale
            $base[$k] = $v;
        }
    }
    return $base;
}

/** Load merged site content (defaults + DB overrides). */
function get_content(): array
{
    $defaults = default_content();
    try {
        $stmt = db()->prepare('SELECT value FROM site_content WHERE key_name = ? LIMIT 1');
        $stmt->execute(['main_v3']);
        $row = $stmt->fetch();
        if ($row && !empty($row['value'])) {
            $stored = json_decode($row['value'], true);
            if (is_array($stored)) {
                return deep_merge($defaults, $stored);
            }
        }
    } catch (Throwable $e) {
        // table may not exist yet — fall back to defaults
    }
    return $defaults;
}

/** Persist the full content array as the 'main_v3' override row. */
function save_content(array $content): void
{
    $json = json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $stmt = db()->prepare('SELECT id FROM site_content WHERE key_name = ? LIMIT 1');
    $stmt->execute(['main_v3']);
    $row = $stmt->fetch();
    if ($row) {
        $u = db()->prepare('UPDATE site_content SET value = ? WHERE id = ?');
        $u->execute([$json, $row['id']]);
    } else {
        $i = db()->prepare('INSERT INTO site_content (id, key_name, value) VALUES (?, ?, ?)');
        $i->execute([uuidv4(), 'main_v3', $json]);
    }
}
