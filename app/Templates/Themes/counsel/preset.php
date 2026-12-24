<?php
/** Counsel — preset content (content v2). Editorial legal tone: measured,
 *  specific, quietly confident. '_examples' are preview-only and never
 *  copied into buyer drafts. */
$u = 'https://images.unsplash.com/';

return [
    'brand' => [
        'name'    => 'Whitfield & Marsh',
        'tagline' => 'Steady counsel since 1998',
        'palette' => 'signature',
        'phone'   => '(555) 014-2200',
        'email'   => 'intake@whitfieldmarsh.example',
        'city'    => 'Greater Boston',
        'hours'   => 'Mon–Fri 8:30am–6pm · Evenings by appointment',
    ],
    'hero' => [
        'kicker'       => 'Attorneys at Law — Est. 1998',
        'headline'     => 'Steady Counsel for Life’s Hard Moments.',
        'subheadline'  => 'A boutique firm for family law, estate planning and small business disputes. Clear advice, honest fees, and a partner who actually calls you back.',
        'image'        => $u . 'photo-1589829545856-d10d557cf95f?w=1600&q=80&auto=format&fit=crop',
        'primary_cta'  => ['label' => 'Book a Free Consultation', 'url' => '#contact'],
        'secondary_cta'=> ['label' => 'Practice Areas', 'url' => '#services'],
    ],
    'stats' => [
        'items' => [
            ['number' => '25+',   'label' => 'Years of practice'],
            ['number' => '1,400+','label' => 'Matters resolved'],
            ['number' => '4.9★',  'label' => 'Client rating'],
            ['number' => '92%',   'label' => 'Settled before trial'],
        ],
    ],
    'services' => [
        'heading'    => 'Practice Areas',
        'subheading' => 'Focused counsel in the matters that shape your family, your assets and your business.',
        'items' => [
            ['title' => 'Family Law & Divorce', 'text' => 'Divorce, custody and support handled with discretion — and a steady hand when emotions run high.'],
            ['title' => 'Estate Planning & Probate', 'text' => 'Wills, trusts and powers of attorney that protect what you’ve built and spare your family the guesswork.'],
            ['title' => 'Business & Commercial Disputes', 'text' => 'Contract fights, partnership dissolutions and collections — resolved at the table when possible, in court when necessary.'],
            ['title' => 'Real Estate & Closings', 'text' => 'Purchases, sales and title questions for homes and commercial property, reviewed line by line.'],
            ['title' => 'Employment Matters', 'text' => 'Severance, non-competes and wrongful termination — for employees and small employers alike.'],
            ['title' => 'Civil Litigation', 'text' => 'When negotiation fails, we try cases. Prepared, methodical, and honest about your odds.'],
        ],
    ],
    'team' => [
        'heading' => 'The Attorneys',
        'items' => [
            ['name' => 'Margaret Whitfield', 'role' => 'Founding Partner', 'image' => $u . 'photo-1573496359142-b8d87734a5a2?w=400&q=80&auto=format&fit=crop'],
            ['name' => 'Daniel Marsh', 'role' => 'Managing Partner', 'image' => $u . 'photo-1560250097-0b93528c311a?w=400&q=80&auto=format&fit=crop'],
            ['name' => 'Priya Raghunathan', 'role' => 'Senior Associate', 'image' => $u . 'photo-1580489944761-15a19d654956?w=400&q=80&auto=format&fit=crop'],
        ],
    ],
    'reviews' => [
        'heading' => 'What Clients Say',
    ],
    'about' => [
        'heading' => 'A Small Firm on Purpose',
        'body'    => "Whitfield & Marsh was founded on a simple idea: people going through hard legal problems deserve a lawyer who knows their name.\n\nTwenty-five years later we remain deliberately small — three attorneys, no case managers, no handoffs. The partner you meet on day one is the partner who stands next to you in court.",
        'image'   => $u . 'photo-1521791136064-7986c2920216?w=1200&q=80&auto=format&fit=crop',
    ],
    'faq' => [
        'heading' => 'Questions Clients Ask',
        'items' => [
            ['q' => 'What does an initial consultation cost?', 'a' => 'Nothing. The first thirty minutes are free — and we’ll tell you honestly if you don’t need a lawyer at all.'],
            ['q' => 'How do you bill?', 'a' => 'Flat fees for most estate planning and uncontested matters; hourly for litigation. You approve a written fee agreement before we bill a dollar.'],
            ['q' => 'Will I work with the attorney I meet?', 'a' => 'Yes. We don’t hand cases to juniors or case managers — your attorney stays your attorney from intake to resolution.'],
            ['q' => 'How long will my matter take?', 'a' => 'Uncontested matters often close in weeks. Litigation follows the court’s calendar — we’ll give you a realistic timeline up front, not a sales pitch.'],
            ['q' => 'Do you take cases outside Boston?', 'a' => 'We practice throughout eastern Massachusetts. If your matter needs local counsel elsewhere, we’ll help you find the right firm.'],
        ],
    ],
    'cta' => [
        'heading'    => 'Let’s Talk About Your Situation',
        'subheading' => 'A free 30-minute consultation. No obligation, no legalese — just a clear read on where you stand.',
        'primary_cta'   => ['label' => 'Book a Free Consultation', 'url' => '#contact'],
        'secondary_cta' => ['label' => '', 'url' => ''],
    ],
    'contact' => [
        'heading'      => 'Start the Conversation',
        'form_heading' => 'Request a free consultation',
    ],
    'seo' => [
        'title'       => '',
        'description' => '',
    ],
    '_examples' => [
        'reviews' => [
            ['name' => 'Susan D.', 'location' => 'Cambridge', 'rating' => 5, 'text' => 'Margaret handled my divorce with more care than I thought a lawyer could have. She explained every step and never once made me feel like a case number.'],
            ['name' => 'Robert & Elaine K.', 'location' => 'Newton', 'rating' => 5, 'text' => 'Our estate plan had been “on the list” for a decade. Two meetings with Daniel and it was done — thoroughly, and for the flat fee he quoted.'],
            ['name' => 'Marcus T.', 'location' => 'Boston', 'rating' => 5, 'text' => 'A vendor sued my restaurant. Priya settled it in six weeks for a third of what they demanded. I don’t write reviews. I’m writing this one.'],
        ],
    ],
];
