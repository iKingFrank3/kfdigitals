<?php
/** Lexington — preset content (content v2). Prestige legal voice: measured,
 *  authoritative, discreet. '_examples' are preview-only and never copied
 *  into buyer drafts. */
$u = 'https://images.unsplash.com/';

return [
    'brand' => [
        'name'    => 'Hale & Whitmore LLP',
        'tagline' => 'Counsel of consequence since 1962',
        'palette' => 'signature',
        'phone'   => '(555) 011-4400',
        'email'   => 'inquiries@halewhitmore.example',
        'city'    => 'New York & Connecticut',
        'hours'   => 'By appointment',
    ],
    'hero' => [
        'kicker'       => 'Est. 1962 · Attorneys & Counselors',
        'headline'     => 'Where Judgment Is the Practice.',
        'subheadline'  => 'Complex litigation, private wealth and sophisticated transactions for clients who measure counsel in decades, not invoices.',
        'image'        => $u . 'photo-1505664194779-8beaceb93744?w=1400&q=80&auto=format&fit=crop',
        'primary_cta'  => ['label' => 'Request a Consultation', 'url' => '#contact'],
        'secondary_cta'=> ['label' => 'Practice Areas', 'url' => '#services'],
    ],
    'stats' => [
        'items' => [
            ['number' => '62',   'label' => 'Years of practice'],
            ['number' => '31',   'label' => 'Attorneys'],
            ['number' => '$2.1B','label' => 'Recovered & defended'],
            ['number' => '4',    'label' => 'Ranked practice groups'],
        ],
    ],
    'services' => [
        'heading'    => 'Practice Areas',
        'subheading' => 'A deliberately narrow bench — depth over breadth, partner-led throughout.',
        'items' => [
            ['title' => 'Complex Commercial Litigation', 'text' => 'Bet-the-company disputes, securities claims and appellate work — tried, not just threatened.'],
            ['title' => 'Private Wealth & Trusts', 'text' => 'Multi-generational planning, trust administration and contested estates handled with discretion.'],
            ['title' => 'Mergers & Acquisitions', 'text' => 'Middle-market transactions from letter of intent to close — and the disputes that follow when they must.'],
            ['title' => 'White Collar & Investigations', 'text' => 'Internal investigations and regulatory defense, conducted quietly and resolved cleanly.'],
            ['title' => 'Real Estate & Land Use', 'text' => 'Acquisitions, development entitlements and landmark disputes across two states.'],
            ['title' => 'Executive Employment Counsel', 'text' => 'Compensation, restrictive covenants and separations for boards and their most senior people.'],
        ],
    ],
    'team' => [
        'heading' => 'The Partners',
        'items' => [
            ['name' => 'Eleanor Whitmore', 'role' => 'Managing Partner', 'image' => $u . 'photo-1573497019940-1c28c88b4f3e?w=400&q=80&auto=format&fit=crop'],
            ['name' => 'Charles Hale III', 'role' => 'Litigation Chair', 'image' => $u . 'photo-1556157382-97eda2d62296?w=400&q=80&auto=format&fit=crop'],
            ['name' => 'Amara Okafor', 'role' => 'Private Wealth Chair', 'image' => $u . 'photo-1580489944761-15a19d654956?w=400&q=80&auto=format&fit=crop'],
        ],
    ],
    'reviews' => [
        'heading' => 'In Their Words',
    ],
    'about' => [
        'heading' => 'Sixty Years of Quiet Wins',
        'body'    => "Hale & Whitmore was founded in 1962 on a premise other firms called old-fashioned: that a lawyer's work should outlast the retainer.\n\nThree generations later, that discipline shows in the roster — clients who arrived with a single dispute and stayed for their children's estates. We don't advertise outcomes. Our clients' longevity is the advertisement.",
        'image'   => $u . 'photo-1505664194779-8beaceb93744?w=1200&q=80&auto=format&fit=crop',
    ],
    'faq' => [
        'heading' => 'What Clients Ask First',
        'items' => [
            ['q' => 'Do you take contingency matters?', 'a' => 'Selectively, in litigation where the merits justify it. Most engagements are billed hourly or on fixed-fee arrangements agreed in advance.'],
            ['q' => 'Who will handle my matter?', 'a' => 'A named partner, supported by a small team. The attorney you meet is the attorney who answers your calls.'],
            ['q' => 'How are fees structured?', 'a' => 'Hourly for advisory work, fixed fees for defined transactions, and hybrid or contingency terms in appropriate litigation. You\'ll have it in writing before we begin.'],
            ['q' => 'Do you work with clients outside New York?', 'a' => 'Our admitted jurisdictions are New York and Connecticut; for matters elsewhere we co-counsel with firms we trust and remain your point of contact.'],
            ['q' => 'Is the first consultation confidential?', 'a' => 'Entirely — whether or not you retain us. Privilege attaches at the consultation, not the engagement letter.'],
        ],
    ],
    'cta' => [
        'heading'    => 'Some Matters Deserve a Conversation',
        'subheading' => 'A confidential consultation with a partner — not a call screener.',
        'primary_cta'   => ['label' => 'Request a Consultation', 'url' => '#contact'],
        'secondary_cta' => ['label' => '', 'url' => ''],
    ],
    'contact' => [
        'heading'      => 'Begin in Confidence',
        'form_heading' => 'Request a confidential consultation',
    ],
    'seo' => [
        'title'       => '',
        'description' => '',
    ],
    '_examples' => [
        'reviews' => [
            ['name' => 'A family office', 'location' => 'Greenwich', 'rating' => 5, 'text' => 'They settled in six weeks what two prior firms couldn\'t in two years — and never once asked for more scope than the matter needed.'],
            ['name' => 'Retired CEO, manufacturing', 'location' => 'Stamford', 'rating' => 5, 'text' => 'Eleanor redrafted our family trust after an acquisition. My grandchildren will thank her; I already do, every quarter the statements arrive clean.'],
            ['name' => 'General counsel, regional bank', 'location' => 'New York', 'rating' => 5, 'text' => 'The rare firm whose estimate, strategy and outcome all match. I stop being nervous when their names are on the signature block.'],
        ],
    ],
];
