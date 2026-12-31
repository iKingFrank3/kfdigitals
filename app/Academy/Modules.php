<?php

namespace App\Academy;

/**
 * VA Academy course structure — content lives in code (version-controlled;
 * changes ship via deploy). Condensed from KF_Digitals_VA_Growth_Blueprint.md.
 *
 * Module shape:
 *   key, title, ref (blueprint section), lessons[], quiz[]
 * Lesson shape:
 *   key, title, type, body (markdown-ish), plus optional:
 *     ack_label  — 'ack' lessons need a rules checkbox POST
 *     tour_url   — 'tour' lessons complete when the guided tour finishes
 *     open_url   — 'open' lessons complete when the VA opens the page
 *     widget     — 'calc' | 'selfcheck' | 'order' | 'walkthrough' in-page tool
 * Quiz shape: q, options[], correct (0-based). Pass ≥ PASS_SCORE (80%).
 */
class Modules
{
    /** Minimum quiz percentage required to pass a module. */
    public const PASS_SCORE = 80;

    /** Ordered module list. */
    public static function all(): array
    {
        return [
            // ------------------------------------------------ 0 · WELCOME --
            [
                'key'   => 'welcome',
                'title' => 'Welcome, mission & safety rules',
                'ref'   => 'Intro · How to use',
                'lessons' => [
                    [
                        'key'   => 'welcome.mission',
                        'title' => 'Mission & operating assumptions',
                        'type'  => 'read',
                        'body'  => <<<'MD'
**Mission:** consistently identify qualified small-business owners, start useful conversations online, demonstrate an appropriate website, guide interested prospects through approved checkout, and hand off paid projects for completion.

**Operating assumptions:**
- One VA, two hours per weekday.
- Approved KF Digitals templates and catalog-controlled prices.
- **No independent discounting, refunds, or publishing.** Confirm current features and prices before sending anything.

**Success definition:** verified paid customers and delivered websites — *not* message volume. There is no guarantee of sales; the first 30 days are a measured experiment.
MD,
                    ],
                    [
                        'key'   => 'welcome.safety',
                        'title' => 'Safety rules — acknowledge to continue',
                        'type'  => 'ack',
                        'ack_label' => 'I have read these rules and agree to follow them on every shift.',
                        'body'  => <<<'MD'
- Do **not** solicit people based on race or other protected characteristics. Target business service type, publicly demonstrated need, location and activity.
- Never scrape private data or send unsolicited marketing SMS.
- Respect platform rules, opt-outs and email law.
- Every prospect and contact is recorded in the CRM — no spreadsheet-only shadow pipeline.
- Use scripts as frameworks with truthful observations; never fabricate reviews, customer outcomes, scarcity, or preview work.
- Customer replies and paid-project work always outrank new prospecting.
- Every Friday, review channel and niche conversion and revise one variable at a time.
MD,
                    ],
                ],
                'quiz' => [
                    [
                        'q' => 'What counts as success for this role?',
                        'options' => [
                            'Verified paid customers and delivered websites',
                            'Maximum number of DMs sent per day',
                            'Number of new Instagram followers',
                            'How many previews are created per week',
                        ],
                        'correct' => 0,
                    ],
                    [
                        'q' => 'How are the first 30 days framed?',
                        'options' => [
                            'A guaranteed sales ramp',
                            'A measured experiment',
                            'A probation period with quota',
                            'A training period with no real outreach',
                        ],
                        'correct' => 1,
                    ],
                    [
                        'q' => 'Which of these is NEVER allowed in outreach?',
                        'options' => [
                            'A truthful observation about their business',
                            'Fabricated reviews or fake urgency',
                            'Asking permission before making a mockup',
                            'Using an approved script as a framework',
                        ],
                        'correct' => 1,
                    ],
                    [
                        'q' => 'Prospect targeting must be based on…',
                        'options' => [
                            'Owner demographics',
                            'Business service type, demonstrated need, location and activity',
                            'How many followers the account has',
                            'Whether the owner looks successful',
                        ],
                        'correct' => 1,
                    ],
                    [
                        'q' => 'Who can approve a discount, refund, or site publication?',
                        'options' => [
                            'Any VA with checkout capability',
                            'The VA who closed the sale',
                            'Only the founder/admin — never a VA independently',
                            'The customer, through the portal',
                        ],
                        'correct' => 2,
                    ],
                ],
            ],

            // ------------------------------------------ 1 · PLATFORM TOUR --
            [
                'key'   => 'platform-tour',
                'title' => 'Platform tour',
                'ref'   => 'Staff portal',
                'lessons' => [
                    [
                        'key'   => 'tour.dashboard',
                        'title' => 'Guided tour: Dashboard',
                        'type'  => 'tour',
                        'tour_url' => '/staff?tour=dashboard',
                        'body'  => 'Your landing page: ops counts, queues, and the cards that need attention today.',
                    ],
                    [
                        'key'   => 'tour.leads',
                        'title' => 'Guided tour: Leads drawer',
                        'type'  => 'tour',
                        'tour_url' => '/staff/leads?tour=leads',
                        'body'  => 'The pipeline — adding a lead, claiming, logging interactions, and issuing growth-offer quotes (Growth → Orders) all happen from the lead drawer.',
                    ],
                    [
                        'key'   => 'read.growth-work',
                        'title' => 'The growth work queue',
                        'type'  => 'read',
                        'body'  => 'All fulfillment work lands in Growth → Work queue: market reviews, domain tasks, SEO recommendations, renewals. Claim items, move them through progress states, and resolve with notes.',
                    ],
                    [
                        'key'   => 'read.growth-orders',
                        'title' => 'Orders & quotes',
                        'type'  => 'read',
                        'body'  => 'Every sale is a growth order bound to an immutable offer. Issue quotes for prospects from Growth → Orders; domain, hosting, export and SEO queues live beside it.',
                    ],
                    [
                        'key'   => 'tour.today',
                        'title' => 'Guided tour: Today page',
                        'type'  => 'tour',
                        'tour_url' => '/staff/today?tour=today',
                        'body'  => 'Your daily operating system: schedule, checklists, live queues and the daily report.',
                    ],
                    [
                        'key'   => 'tour.scripts',
                        'title' => 'Guided tour: Scripts library',
                        'type'  => 'tour',
                        'tour_url' => '/staff/scripts?tour=scripts',
                        'body'  => 'Every approved message template, with placeholders and one-click copy.',
                    ],
                ],
                'quiz' => [
                    [
                        'q' => 'Where do you create a website preview for a lead?',
                        'options' => [
                            'From the lead drawer (Create preview)',
                            'From the customer portal',
                            'By emailing the admin',
                            'From the marketing site',
                        ],
                        'correct' => 0,
                    ],
                    [
                        'q' => 'How are production tasks created?',
                        'options' => [
                            'Manually by the VA after every preview',
                            'Automatically when a checkout payment is verified',
                            'By the customer in their portal',
                            'Weekly, in bulk, by the admin',
                        ],
                        'correct' => 1,
                    ],
                    [
                        'q' => 'What does the client-access flow hand to the customer?',
                        'options' => [
                            'A temporary admin login',
                            'An access code plus a one-time-displayed passcode',
                            'The raw builder URL',
                            'A PDF of the site',
                        ],
                        'correct' => 1,
                    ],
                    [
                        'q' => 'A checkout link is generated from…',
                        'options' => [
                            'A price you type in yourself',
                            'The live draft, at catalog prices',
                            'A spreadsheet of approved prices',
                            'The customer\'s plan settings',
                        ],
                        'correct' => 1,
                    ],
                    [
                        'q' => 'Where does your day start and end after onboarding?',
                        'options' => [
                            'The leads list',
                            'The Today page',
                            'The funnel dashboard',
                            'Your email inbox',
                        ],
                        'correct' => 1,
                    ],
                ],
            ],

            // ---------------------------------------- 2 · OFFER & CUSTOMER --
            [
                'key'   => 'offer-customer',
                'title' => 'The offer & customer',
                'ref'   => 'Part I §1–3',
                'lessons' => [
                    [
                        'key'   => 'offer.what',
                        'title' => 'What KF Digitals sells',
                        'type'  => 'read',
                        'body'  => <<<'MD'
Template-based websites with a self-service customization journey, account portal, site editing, leads, bookings and optional shop features.

**The value statement:** *"A professional home for your business that shows your work, explains services and policies, and sends customers to your existing booking or inquiry process."*

Never promise more clients, search rankings, or guaranteed revenue. Never imply a free custom website is included. Explain one-time template cost, recurring hosting, domain options, and add-ons **separately**.

**The offer ladder:**
1. Show a relevant template
2. Ask what the site must accomplish
3. Offer a preview to interested, qualified prospects
4. Recommend the lowest suitable *current* catalog plan
5. Send an itemized checkout
6. Complete onboarding and delivery
MD,
                    ],
                    [
                        'key'   => 'offer.niches',
                        'title' => 'Target niches & fit signals',
                        'type'  => 'read',
                        'body'  => <<<'MD'
**Primary (first two weeks):** braiders, locticians, natural-hair stylists, salon-suite operators, nail technicians, lash artists.

**Secondary tests (weeks 3–4):** custom cake bakers, event decorators, mobile auto detailers — one secondary niche at a time.

**Strong fit signals:** recent business posts; clear paid services; no functional standalone website or an obvious information gap; confusing service menus; no centralized FAQ/policy page; good visual assets; a public contact route; an approved matching template.

**Poor fit:** no commercial activity; already has an excellent site with no gap; no permission to contact; previously declined; fake or suspicious business; demands features outside the catalog.
MD,
                    ],
                    [
                        'key'   => 'offer.scoring',
                        'title' => 'Prospect scoring — try the calculator',
                        'type'  => 'tool',
                        'widget' => 'calc',
                        'body'  => <<<'MD'
Score every prospect out of 100 before deciding to contact:

| Signal | Points |
|---|---:|
| Posted business work in last 7 days | 20 |
| No adequate standalone website / clear issue | 25 |
| Identifiable paid services | 15 |
| Active booking, ordering or inquiry process | 15 |
| Quality business photos and details | 10 |
| Publicly welcomes business inquiries | 10 |
| Matches an approved template | 5 |

**Priority:** 75–100 high · 50–74 medium · below 50 low. These are internal heuristics — always record the *actual observed problem* alongside the score.

**Complete this lesson by scoring the practice prospect below.**
MD,
                    ],
                ],
                'quiz' => [
                    [
                        'q' => 'A prospect scores 82 on the calculator. Their priority is…',
                        'options' => ['Low', 'Medium', 'High', 'Do not contact'],
                        'correct' => 2,
                    ],
                    [
                        'q' => 'Which is a POOR fit signal?',
                        'options' => [
                            'Recent business posts with clear paid services',
                            'An excellent existing website with no identifiable gap',
                            'A publicly listed business contact route',
                            'Good visual assets',
                        ],
                        'correct' => 1,
                    ],
                    [
                        'q' => 'What comes right BEFORE offering a preview in the offer ladder?',
                        'options' => [
                            'Sending the checkout link',
                            'Asking what the site must accomplish',
                            'Recommending a plan',
                            'Completing onboarding',
                        ],
                        'correct' => 1,
                    ],
                    [
                        'q' => 'Which promise may a VA make?',
                        'options' => [
                            '"This will rank you #1 on Google"',
                            '"You\'ll get more clients within a month"',
                            '"A professional home that shows your work and explains your services"',
                            '"A free custom website is included"',
                        ],
                        'correct' => 2,
                    ],
                    [
                        'q' => 'Weeks 3–4 secondary niches should be tested…',
                        'options' => [
                            'All at once for faster data',
                            'One at a time',
                            'Only if the primary niches fail completely',
                            'Never — stick to primary',
                        ],
                        'correct' => 1,
                    ],
                ],
            ],

            // -------------------------------------------- 3 · DAILY O.S. --
            [
                'key'   => 'daily-os',
                'title' => 'Daily operating system',
                'ref'   => 'Part II §4–7',
                'lessons' => [
                    [
                        'key'   => 'daily.schedule',
                        'title' => 'The two-hour weekday schedule',
                        'type'  => 'read',
                        'body'  => <<<'MD'
| Time | Action | Deliverable |
|---|---|---|
| 00–20 min | Reply to warm leads, customers and overdue follow-ups | Every urgent conversation answered or assigned |
| 20–45 min | Research 5–8 candidates on Instagram/Facebook/Google | 5–8 CRM records or justified rejections |
| 45–70 min | Send 4–6 personalized, permitted first contacts | Logged messages and next-action dates |
| 70–105 min | Qualify warm replies; make one approved preview or complete production work | Preview / checkout / production progress |
| 105–120 min | Update CRM, schedule follow-ups, submit report | Clean pipeline and daily report |

**Override rule:** if a paid project is blocked or an interested prospect is waiting, spend more time resolving it and less on new outreach. Never chase a message quota at the expense of active customers.
MD,
                    ],
                    [
                        'key'   => 'daily.checklists',
                        'title' => 'Opening & closing checklists',
                        'type'  => 'read',
                        'body'  => <<<'MD'
**Opening:**
- Open the staff portal and review assigned lead and customer queues
- Check messages since last shift; purchase and delivery questions first
- Check follow-up dates and do-not-contact status
- Check pending previews, checkout links, payments and build tasks
- Confirm approved prices, current templates and campaign restrictions
- Record today's priority 3 tasks

**Closing:**
- Every message and reply recorded with channel and timestamp
- Every active prospect has an owner, stage, next action and date
- No prospect contacted after opting out
- All preview promises and deadlines documented
- Paid customers moved only after Stripe-confirmed payment
- Escalations and blockers sent to the founder
- Daily report submitted

Both checklists live on the **Today** page and are saved per day.
MD,
                    ],
                    [
                        'key'   => 'daily.cadence',
                        'title' => 'Weekly cadence & targets',
                        'type'  => 'read',
                        'body'  => <<<'MD'
- **Monday:** review pipeline, referral requests, select 20–30 research candidates, confirm niche
- **Tuesday:** research + personalized outreach + follow-ups; prepare requested demos
- **Wednesday:** continue outreach; post one educational example; resolve warm-lead questions
- **Thursday:** deliver previews, send accurate pricing and checkout links; reach out to approved partners
- **Friday:** follow-ups, case-study or educational post, weekly metrics, learnings, next-week experiments

**Initial weekly targets (experiments, not benchmarks):** 25–40 researched · 20–30 personalized first contacts · 3–5 genuine conversations · 1–3 requested previews · one paid customer as a stretch goal. Track time spent per sale.
MD,
                    ],
                    [
                        'key'   => 'daily.today',
                        'title' => 'Preview: your Today page',
                        'type'  => 'open',
                        'open_url' => '/staff/today',
                        'body'  => 'Open the Today page to see where the schedule, checklists, live queues and daily report live. It unlocks for real work after sign-off — look around, then come back.',
                    ],
                ],
                'quiz' => [
                    [
                        'q' => 'What is the FIRST block of every shift?',
                        'options' => [
                            'Research new candidates',
                            'Reply to warm leads, customers and overdue follow-ups',
                            'Post on social media',
                            'Send first-contact DMs',
                        ],
                        'correct' => 1,
                    ],
                    [
                        'q' => 'A paid project is blocked mid-shift. You should…',
                        'options' => [
                            'Keep prospecting — the schedule is fixed',
                            'Drop outreach and spend the time unblocking it',
                            'Skip the daily report',
                            'Wait for tomorrow',
                        ],
                        'correct' => 1,
                    ],
                    [
                        'q' => 'Which is part of the CLOSING checklist?',
                        'options' => [
                            'Select 20–30 research candidates',
                            'Confirm approved prices',
                            'No prospect contacted after opting out',
                            'Post one educational example',
                        ],
                        'correct' => 2,
                    ],
                    [
                        'q' => 'Weekly first-contact target (initial experiment)?',
                        'options' => ['5–10', '20–30', '50–75', '100+'],
                        'correct' => 1,
                    ],
                    [
                        'q' => 'When may a lead be moved to "won"?',
                        'options' => [
                            'When they say they\'ll pay',
                            'When you send the checkout link',
                            'Only after Stripe-confirmed payment',
                            'When the preview is accepted',
                        ],
                        'correct' => 2,
                    ],
                ],
            ],

            // ------------------------------------- 4 · DISCOVERY/OUTREACH --
            [
                'key'   => 'discovery-outreach',
                'title' => 'Discovery & outreach',
                'ref'   => 'Part III §8–12',
                'lessons' => [
                    [
                        'key'   => 'discovery.ig',
                        'title' => 'Research workflow: Instagram',
                        'type'  => 'read',
                        'body'  => <<<'MD'
1. Search service + city (`stl braider`, `Atlanta loctician`, `Chicago nail tech`), relevant hashtags and location posts.
2. Open a business account; confirm it is active and offers paid services.
3. Review bio and linked booking/website — **follow the link before declaring it inadequate**.
4. Review recent posts to identify one genuine detail (service, recent work, FAQ, or booking difficulty).
5. Find a *public business* contact method — never collect private personal numbers.
6. Score the prospect; check the CRM for duplicates, prior contact and suppression.
7. Record business name, public profile URL, city, niche, website, observation, score, contact route and next step.
8. Send a short relevant message only when platform rules allow — no mass automation or repeated unsolicited DMs.
MD,
                    ],
                    [
                        'key'   => 'discovery.fb',
                        'title' => 'Research workflow: Facebook & Google listings',
                        'type'  => 'read',
                        'body'  => <<<'MD'
**Facebook:**
- Search local business pages and entrepreneur/beauty communities.
- Read group promotion rules *before* commenting or posting.
- Identify owners explicitly asking about websites, booking links, menus or online sales.
- Answer the question usefully in public; disclose affiliation when relevant.
- Contact privately only when invited or permitted; record consent/context.

**Google business listings:**
- Search niche + city; examine public listings.
- Check whether a working website is linked — a missing link does not mean no website.
- Open any existing site on mobile; find a concrete friction point (hidden booking button, outdated menu, missing service area).
- Verify activity through public channels; use a published business contact route; record the exact URL and observation.
MD,
                    ],
                    [
                        'key'   => 'discovery.intent',
                        'title' => 'High-intent opportunities',
                        'type'  => 'read',
                        'body'  => <<<'MD'
Prioritize public posts where an owner asks for a website, online booking, a better menu, help getting leads, or a portfolio.

Answer their question and explain a suitable solution — this can be higher intent than contacting a random active profile.

Do not hijack community discussions or spam subreddits.
MD,
                    ],
                    [
                        'key'   => 'discovery.rules',
                        'title' => 'Message rules — self-check',
                        'type'  => 'tool',
                        'widget' => 'selfcheck',
                        'body'  => <<<'MD'
Before every first contact, confirm ALL of these are true:

- 40–90 words; one accurate personalized observation and one easy question
- I have permission context (public business contact route, platform rules allow)
- No fake familiarity, fake audits, false urgency or guaranteed results
- I asked/ask permission before spending time on a custom mockup or sending attachments
- Only ONE gentle follow-up planned after 3–5 days if unanswered — then stop
- If they decline or opt out, I suppress immediately across channels
- No unsolicited marketing SMS — SMS needs documented opt-in and an approved workflow
- For U.S. commercial email: accurate headers/subject, ad identification where required, valid postal address, functional opt-out and prompt suppression
MD,
                    ],
                ],
                'quiz' => [
                    [
                        'q' => 'An Instagram bio has a link. When is it fair to call their web presence inadequate?',
                        'options' => [
                            'Immediately — a bio link is never a real website',
                            'Only after following the link and checking it',
                            'If the account has under 1,000 followers',
                            'If they post daily stories',
                        ],
                        'correct' => 1,
                    ],
                    [
                        'q' => 'A first-contact message should be…',
                        'options' => [
                            'Under 20 words — keep it minimal',
                            '40–90 words with one genuine observation and one easy question',
                            'A full pitch deck worth of detail',
                            'The same template sent to everyone',
                        ],
                        'correct' => 1,
                    ],
                    [
                        'q' => 'A DM goes unanswered. The policy is…',
                        'options' => [
                            'Follow up daily until they reply',
                            'One gentle follow-up after 3–5 days, then stop',
                            'Message them on a different platform too',
                            'Add them to the email list instead',
                        ],
                        'correct' => 1,
                    ],
                    [
                        'q' => 'Someone asks you not to contact them. You must…',
                        'options' => [
                            'Suppress them immediately across channels',
                            'Wait a week and try a different angle',
                            'Ask an admin to contact them instead',
                            'Only stop messaging on that platform',
                        ],
                        'correct' => 0,
                    ],
                    [
                        'q' => 'When is a marketing SMS acceptable?',
                        'options' => [
                            'Whenever the number is public',
                            'Only with documented opt-in and an approved compliance workflow',
                            'If the message is under 90 words',
                            'Never under any circumstances — SMS is banned outright',
                        ],
                        'correct' => 1,
                    ],
                ],
            ],

            // -------------------------------------- 5 · SCRIPTS/OBJECTIONS --
            [
                'key'   => 'scripts-objections',
                'title' => 'Scripts & objections',
                'ref'   => 'Part IV §13–26',
                'lessons' => [
                    [
                        'key'   => 'scripts.first',
                        'title' => 'First-contact scripts',
                        'type'  => 'read',
                        'body'  => <<<'MD'
Scripts are **frameworks** — replace every `[placeholder]` with a truthful, verified detail.

**Braider/stylist (Instagram):** *"Hey [name]! I saw your [specific recent style/service] — the [true detail] stood out. I work with KF Digitals, helping independent stylists put services, galleries, policies and booking links into one professional website. I noticed [verified gap]. Would you be open to seeing a relevant design example?"*

**Nail/lash:** *"Hi [name], your [specific recent work] looks great. I'm with KF Digitals. We help independent beauty businesses present their services, work and booking information on a branded website. I noticed [verified observation]. Would a quick example be useful?"*

**Baker/decorator:** *"Hi [name], I came across your [specific cake/decor project]. Do customers usually find your prices and order instructions through posts or DMs? I work with KF Digitals; we make sites that organize galleries, packages and inquiries. Would you like to see a relevant example?"*

**Email** adds a subject line plus the compliance footer: postal address, commercial disclosure, unsubscribe.
MD,
                    ],
                    [
                        'key'   => 'scripts.mid',
                        'title' => 'Qualification, preview & closing scripts',
                        'type'  => 'read',
                        'body'  => <<<'MD'
**Warm response / qualification:** *"Thanks for replying! What do you most want a website to do: show your work, explain prices and policies, collect inquiries, or send people to your current booking page? What do you use today?"*

**Preview permission:** *"Based on [their stated goal], I can prepare a sample using one of our existing designs. It will be a private demonstration, not your published website. Would you like me to put one together? Please only send images or branding you have permission to use."*

**Preview delivery:** *"Here's the preview we discussed: [approved preview URL]. I organized [agreed elements] around your goal of [goal]. It's a draft, not a live official business site. Does the layout fit your brand, or would you change anything?"*

**Closing / checkout:** *"Based on your goal of [goal], [actual package] looks like the best fit. It includes [verified features]. The itemized cost is [one-time amount] plus [recurring amount and billing frequency], with [domain/add-on details]. If you'd like to proceed, here's the secure checkout: [catalog-generated link]."*
MD,
                    ],
                    [
                        'key'   => 'scripts.objections',
                        'title' => 'Objections, follow-ups, referrals & partners',
                        'type'  => 'read',
                        'body'  => <<<'MD'
**"I already use StyleSeat/Linktree":** *"That makes sense; you can keep your current booking service. Your website would be a branded home for your services, gallery, policies and FAQs, with a button linking to your existing booking page. Would seeing that side by side help?"*

**Price objection:** *"I understand. We should only recommend something that fits your budget and needs. Is the concern the one-time setup, the monthly cost, or both? I can explain the actual available packages — no pressure."*

**Preview follow-up:** *"Hi [name], checking in on the preview you asked for: [link]. Did it match what you pictured for [business]? Happy to answer questions or leave it there if the timing isn't right."*

**Final follow-up:** *"Hi [name], I'll close out my follow-up for now. If a website becomes a priority later, you can find us at kfdigitals.com. Best wishes with [business]."*

**Referral after delivery:** *"Thanks for working with KF Digitals! If you know another business owner who could use a better website, we'd appreciate an introduction — only share their details with permission."*

**Partner outreach:** *"Hi [name], I noticed you work with [salon suites/beauty students/business owners]. KF Digitals helps independent providers launch professional websites. Would you be open to exploring a useful website resource or approved referral arrangement?"*
MD,
                    ],
                    [
                        'key'   => 'scripts.library',
                        'title' => 'Open the Scripts library',
                        'type'  => 'open',
                        'open_url' => '/staff/scripts',
                        'body'  => 'The full library lives at **/staff/scripts** with one-click copy and a live word count (first contacts stay 40–90 words). Open it, try copying a script, then come back.',
                    ],
                ],
                'quiz' => [
                    [
                        'q' => 'Every `[placeholder]` in a script must be filled with…',
                        'options' => [
                            'A generic compliment',
                            'A truthful, verified detail',
                            'Whatever sounds most persuasive',
                            'The same text for every prospect',
                        ],
                        'correct' => 1,
                    ],
                    [
                        'q' => 'Before creating a custom mockup or preview you must…',
                        'options' => [
                            'Just make it — showing is better than asking',
                            'Get the prospect\'s permission first',
                            'Ask the admin for approval each time',
                            'Charge a deposit',
                        ],
                        'correct' => 1,
                    ],
                    [
                        'q' => '"I already use StyleSeat" — the correct response…',
                        'options' => [
                            'Tell them to cancel it',
                            'Position the website as a branded home that links to their existing booking',
                            'Offer a discount to switch',
                            'End the conversation — it\'s a lost lead',
                        ],
                        'correct' => 1,
                    ],
                    [
                        'q' => 'A checkout message must include…',
                        'options' => [
                            'A price you negotiated yourself',
                            'Itemized one-time + recurring cost and the catalog-generated link',
                            'A card details form',
                            'A limited-time discount code you made up',
                        ],
                        'correct' => 1,
                    ],
                    [
                        'q' => 'The final follow-up message should…',
                        'options' => [
                            'Ask one more time why they haven\'t replied',
                            'Close out politely and leave the door open',
                            'Offer an extra discount to force a reply',
                            'Be sent weekly until they respond',
                        ],
                        'correct' => 1,
                    ],
                ],
            ],

            // --------------------------------------------- 6 · CRM & SALES --
            [
                'key'   => 'crm-sales',
                'title' => 'CRM, previews & sales',
                'ref'   => 'Part V §27–31',
                'lessons' => [
                    [
                        'key'   => 'crm.fields',
                        'title' => 'Required CRM fields & stage definitions',
                        'type'  => 'read',
                        'body'  => <<<'MD'
Every prospect gets a complete record — no shadow pipelines.

| Stage | Entry criteria | Next action |
|---|---|---|
| new | Verified candidate added | Research and qualify |
| contacted | Permitted first message sent | Wait / one permitted follow-up |
| responded | Prospect actually replied | Ask needs and goals |
| qualified | Business need and fit confirmed | Offer template/example |
| preview_sent | Working authorized preview shared | Ask for feedback |
| proposal_sent | Actual offer/scope communicated | Answer questions |
| checkout_sent | Catalog-priced checkout sent | Await payment |
| won | Verified Stripe payment | Start production handoff |
| lost | Declined, unqualified or expired | Record reason; suppress if requested |

Do not advance stages to make reports look better. A VA cannot assign themselves customer editing rights.
MD,
                    ],
                    [
                        'key'   => 'crm.stages',
                        'title' => 'Stage-ordering exercise',
                        'type'  => 'tool',
                        'widget' => 'order',
                        'body'  => 'Put the pipeline stages in order. Drag or use the arrows until the sequence is correct — this is the exact order leads move through the CRM.',
                    ],
                    [
                        'key'   => 'crm.preview',
                        'title' => 'Preview standard operating procedure',
                        'type'  => 'read',
                        'body'  => <<<'MD'
1. Confirm genuine interest and permission to create a sample.
2. Choose the closest approved template; check feature eligibility.
3. Use customer-provided or properly licensed media — never copy photos from their social profile without permission.
4. Enter only verified business information; use labeled placeholders for unknowns.
5. Test on mobile and desktop; confirm buttons and forms work or are clearly marked demo-only.
6. Check spelling, business name, services, privacy and pricing claims.
7. Share only the intended draft URL; never publish an official site without customer approval.
8. Log preview URL, date, questions and follow-up.
MD,
                    ],
                    [
                        'key'   => 'crm.checkout',
                        'title' => 'Checkout, payment & production handoff',
                        'type'  => 'read',
                        'body'  => <<<'MD'
1. Confirm package requirements and disclose the total itemized cost.
2. Generate checkout from the server-side catalog — **no manual price overrides**.
3. Never ask for card details by DM, email or SMS.
4. Only Stripe-verified payment marks the deal won.
5. Verify the system created one assigned production task; flag duplicates or missing tasks.
6. Collect authorized assets and missing information via approved channels.
7. Complete assigned edits, QA, and customer review request.
8. The customer retains publication control; escalate billing, access and domain exceptions.

**Production QA:** business name/spelling confirmed · services/prices/policies confirmed by customer · media rights verified · mobile+desktop checked · buttons/forms/booking links tested · no placeholder text or misleading testimonials · customer approval requested and recorded · no VA-initiated publication.
MD,
                    ],
                ],
                'quiz' => [
                    [
                        'q' => 'Correct pipeline order?',
                        'options' => [
                            'new → qualified → contacted → responded → won',
                            'new → contacted → responded → qualified → preview_sent → proposal_sent → checkout_sent → won',
                            'contacted → new → checkout_sent → won',
                            'new → preview_sent → contacted → won',
                        ],
                        'correct' => 1,
                    ],
                    [
                        'q' => 'When can you mark a lead "won" in the UI?',
                        'options' => [
                            'When they agree to buy',
                            'When the checkout link is sent',
                            'Never — only a verified Stripe payment sets won',
                            'When the site goes live',
                        ],
                        'correct' => 2,
                    ],
                    [
                        'q' => 'Preview media rules say…',
                        'options' => [
                            'Use any photo from their Instagram',
                            'Only customer-provided or properly licensed media',
                            'Stock photos are always fine',
                            'Screenshots of competitors\' sites',
                        ],
                        'correct' => 1,
                    ],
                    [
                        'q' => 'A prospect wants to pay. You send…',
                        'options' => [
                            'Your personal payment link',
                            'A request for their card number by DM',
                            'The catalog-generated checkout link at disclosed prices',
                            'An invoice you write yourself',
                        ],
                        'correct' => 2,
                    ],
                    [
                        'q' => 'Who controls site publication?',
                        'options' => [
                            'The VA who built the preview',
                            'The customer — VAs never publish',
                            'Whoever finishes first',
                            'The admin for every site',
                        ],
                        'correct' => 1,
                    ],
                ],
            ],

            // -------------------------------------- 7 · ORGANIC/PARTNERS --
            [
                'key'   => 'organic-partners',
                'title' => 'Organic & partnerships',
                'ref'   => 'Part VI §32–35',
                'lessons' => [
                    [
                        'key'   => 'organic.content',
                        'title' => 'Weekly content engine',
                        'type'  => 'read',
                        'body'  => <<<'MD'
Publish 2–3 useful pieces per week, adjusted to capacity:

- **(A)** a 20–40 second approved template walkthrough
- **(B)** a practical checklist — e.g. "What to include on your braiding service page"
- **(C)** a real before/after case study *with customer permission*

Each piece has ONE call to action to an appropriate landing page or template. Never imply a fictional redesign is a real client.

**Video outline:** 0–3s recognizable business problem · 3–15s show service menu/gallery/booking · 15–25s show mobile experience · last 5s invite viewers to explore an approved template. Captions on; claims accurate.
MD,
                    ],
                    [
                        'key'   => 'organic.community',
                        'title' => 'Community participation',
                        'type'  => 'read',
                        'body'  => <<<'MD'
Choose a few communities with active business-owner questions.

- Read the rules; spend time answering questions *without links*.
- Post educational examples only where self-promotion is allowed.
- Record inbound inquiries — not vanity metrics.

Genuine participation comes before promotion. This is a reputation channel, not a lead scraper.
MD,
                    ],
                    [
                        'key'   => 'organic.partners',
                        'title' => 'Partnership engine & SEO landing pages',
                        'type'  => 'read',
                        'body'  => <<<'MD'
**Partners:** research salon-suite operators, beauty schools, business photographers, event suppliers and entrepreneur groups. Contact 2–3 per week with a concrete benefit — a free educational resource, co-branded workshop, or transparent referral arrangement. Get consent before introductions; disclose paid endorsements or referral compensation.

**SEO landing pages:** build (or request approval for) pages targeting genuine buyer needs — "Websites for Braiders", "Websites for Nail Technicians", "Websites for Custom Bakers". Include one relevant live demo, accurate pricing, FAQs, what's included, existing booking integration and a clear Start Customizing action. No mass-generated thin city pages; no invented testimonials.
MD,
                    ],
                ],
                'quiz' => [
                    [
                        'q' => 'Weekly content volume target?',
                        'options' => ['1 post/month', '2–3 useful pieces per week', '10 posts/day', 'Daily ads'],
                        'correct' => 1,
                    ],
                    [
                        'q' => 'A before/after case study requires…',
                        'options' => [
                            'Nothing — just make it look good',
                            'Customer permission',
                            'A stock photo pair',
                            'Admin approval only',
                        ],
                        'correct' => 1,
                    ],
                    [
                        'q' => 'In communities, the right pattern is…',
                        'options' => [
                            'Post your link in every thread',
                            'Answer questions usefully; promote only where allowed',
                            'DM every member',
                            'Argue with competitors publicly',
                        ],
                        'correct' => 1,
                    ],
                    [
                        'q' => 'Partner outreach needs a concrete benefit such as…',
                        'options' => [
                            '"Please share my link"',
                            'A free educational resource, co-branded workshop, or transparent referral arrangement',
                            'A threat to contact their clients',
                            'Nothing — just ask for favors',
                        ],
                        'correct' => 1,
                    ],
                    [
                        'q' => 'SEO landing pages must NOT include…',
                        'options' => [
                            'A live demo',
                            'Accurate pricing',
                            'Mass-generated thin city pages or invented testimonials',
                            'A Start Customizing action',
                        ],
                        'correct' => 2,
                    ],
                ],
            ],

            // ---------------------------------------------- 8 · METRICS --
            [
                'key'   => 'metrics-improvement',
                'title' => 'Metrics & improvement',
                'ref'   => 'Part VII §36–39',
                'lessons' => [
                    [
                        'key'   => 'metrics.report',
                        'title' => 'The daily report',
                        'type'  => 'read',
                        'body'  => <<<'MD'
Every shift ends with the daily report on the Today page:

- **Research:** candidates reviewed, qualified added, niche
- **Outreach:** new personalized DMs, emails, community interactions, follow-ups
- **Replies:** total, positive, negative, opt-outs
- **Sales:** qualified conversations, previews requested, previews delivered, checkout links, Stripe-confirmed sales, verified revenue
- **Production:** tasks started, completed, waiting on customer
- **Blockers:** specific issue + requested owner action
- **Learning:** message, niche, or objection pattern
- **Tomorrow's top three actions**

Most counts auto-fill from the CRM — you confirm, adjust and complete the rest.
MD,
                    ],
                    [
                        'key'   => 'metrics.scorecard',
                        'title' => 'The weekly scorecard — walkthrough',
                        'type'  => 'tool',
                        'widget' => 'walkthrough',
                        'body'  => <<<'MD'
| Metric | Formula |
|---|---|
| Response rate | Unique responding prospects / unique prospects contacted |
| Positive-interest rate | Positive responders / unique prospects contacted |
| Preview acceptance | Prospects requesting preview / qualified conversations |
| Preview-to-paid | Stripe-confirmed customers / prospects sent preview |
| Prospect-to-paid | Stripe-confirmed customers / unique prospects contacted |
| Revenue per VA hour | Confirmed attributable revenue / VA hours |
| Cost per acquisition | Attributable outreach + labor + tools / new paying customers |
| Site activation | Published approved sites / verified paid customers eligible to publish |

**Always use unique people/businesses — not message counts — as denominators.** Report small samples honestly; don't overinterpret one week.
MD,
                    ],
                    [
                        'key'   => 'metrics.decisions',
                        'title' => 'Decision rules & the first 30 days',
                        'type'  => 'read',
                        'body'  => <<<'MD'
- **Low response:** review relevance, personalization, channel rules and targeting. Test a new first line on a small group — don't just increase volume.
- **Replies but no previews:** ask what actual outcome prospects want; improve example relevance.
- **Previews but no sales:** audit offer clarity, price disclosure, design quality and follow-up; interview consenting prospects.
- **Checkout links but no payment:** verify the checkout flow, surprise fees, unclear deliverables.
- **Sales but delayed delivery:** shift time from prospecting to production; fix handoff bottlenecks.
- **One niche wins:** focus next month there while keeping a small test allocation.

**30-day arc:** W1 setup → W2 test → W3 convert → W4 optimize. Friday founder review: what generated qualified conversations? what converted? what failed? what do customers keep asking? what changes next week?
MD,
                    ],
                ],
                'quiz' => [
                    [
                        'q' => 'Scorecard denominators must be…',
                        'options' => [
                            'Total messages sent',
                            'Unique people/businesses',
                            'Hours worked',
                            'Template views',
                        ],
                        'correct' => 1,
                    ],
                    [
                        'q' => 'Response rate =',
                        'options' => [
                            'Replies / previews',
                            'Unique responding prospects / unique prospects contacted',
                            'Sales / leads',
                            'Hours / revenue',
                        ],
                        'correct' => 1,
                    ],
                    [
                        'q' => 'A week shows 3 replies from 6 contacts. You should…',
                        'options' => [
                            'Report a 50% response rate as a proven trend',
                            'Flag it as a small sample and avoid overinterpreting',
                            'Hide the week from the report',
                            'Double outreach volume immediately',
                        ],
                        'correct' => 1,
                    ],
                    [
                        'q' => '"Replies but no previews" — the blueprint\'s fix is…',
                        'options' => [
                            'Send more messages',
                            'Ask what outcome prospects want; improve example relevance',
                            'Lower all prices',
                            'Stop replying to non-buyers',
                        ],
                        'correct' => 1,
                    ],
                    [
                        'q' => 'Week 3 of the 30-day plan is themed…',
                        'options' => ['Setup', 'Test', 'Convert', 'Optimize'],
                        'correct' => 2,
                    ],
                ],
            ],

            // ------------------------------------ 9 · COMPLIANCE/ESCALATE --
            [
                'key'   => 'compliance-escalation',
                'title' => 'Compliance & escalation',
                'ref'   => 'Part VIII §40–42',
                'lessons' => [
                    [
                        'key'   => 'compliance.rules',
                        'title' => 'Compliance basics',
                        'type'  => 'read',
                        'body'  => <<<'MD'
- **Commercial email (CAN-SPAM):** accurate sender info and subjects, ad identification where required, valid physical postal address, functioning opt-out, honored opt-outs.
- **SMS:** no unsolicited marketing texts. Consent must be obtained and recorded before any approved campaign.
- **Social media:** follow each service's rules and anti-spam restrictions; no automated mass DMs or circumventing limits.
- **Privacy:** business-public information only for initial research; minimize stored personal data; no scraping private profiles or exporting customer lists.

**Tactical notes worth remembering:** specific observations beat generic pitches; referrals compound over time; show the work (short mockup walkthroughs); community trust is earned slowly.
MD,
                    ],
                    [
                        'key'   => 'compliance.escalate',
                        'title' => 'What to escalate — immediately',
                        'type'  => 'read',
                        'body'  => <<<'MD'
Escalate to the founder right away when you hit any of these:

- Threats or complaints
- Privacy requests or opt-outs (suppress first, then report)
- Payment disputes or refund requests
- Custom pricing requests
- Credential or access issues
- Requests for unauthorized publishing
- Any prospect asking for features the catalog doesn't support

Escalation is a strength, not a failure — the founder owns pricing, legal and account-level decisions.
MD,
                    ],
                ],
                'quiz' => [
                    [
                        'q' => 'Scenario: a prospect replies angrily and threatens to report you. You…',
                        'options' => [
                            'Apologize and keep pitching',
                            'Escalate immediately to the founder and stop contact',
                            'Delete the lead silently',
                            'Reply with a discount offer',
                        ],
                        'correct' => 1,
                    ],
                    [
                        'q' => 'Scenario: a customer asks for a refund. You…',
                        'options' => [
                            'Process it from the checkout dashboard',
                            'Promise a partial refund to calm them down',
                            'Escalate — refunds are never a VA decision',
                            'Ignore it unless they ask twice',
                        ],
                        'correct' => 2,
                    ],
                    [
                        'q' => 'Scenario: a lead asks you to "just publish the site now". You…',
                        'options' => [
                            'Publish it — they asked',
                            'Escalate; the customer controls publication through the portal',
                            'Ask another VA to do it',
                            'Mark the task complete',
                        ],
                        'correct' => 1,
                    ],
                    [
                        'q' => 'Scenario: a prospect asks for a feature outside the catalog. You…',
                        'options' => [
                            'Promise it and figure it out later',
                            'Escalate — never promise unsupported features',
                            'Build it yourself',
                            'Tell them it exists when it doesn\'t',
                        ],
                        'correct' => 1,
                    ],
                    [
                        'q' => 'Scenario: a prospect asks for a special price. You…',
                        'options' => [
                            'Offer 15% off to close',
                            'Escalate — custom pricing is a founder decision',
                            'Create your own promo code',
                            'Give them a lower quote by email',
                        ],
                        'correct' => 1,
                    ],
                    [
                        'q' => 'Commercial email in the U.S. requires…',
                        'options' => [
                            'Nothing — email is unregulated',
                            'Accurate headers/subjects, ad identification where required, valid postal address, working opt-out',
                            'Only an unsubscribe link',
                            'The recipient\'s phone number',
                        ],
                        'correct' => 1,
                    ],
                ],
            ],
            // ------------------------------------------- 6 · MARKET RESEARCH --
            [
                'key'   => 'market-research',
                'title' => 'Market research & evidence discipline',
                'ref'   => 'Growth platform · Phase 2',
                'lessons' => [
                    [
                        'key'   => 'research.evidence',
                        'title' => 'Evidence discipline — unknown is not zero',
                        'type'  => 'read',
                        'body'  => <<<'MD'
Market research at KF Digitals runs on **recorded evidence**, not hunches. Every observation you capture has a criterion, a source, a date, and a result state.

**The core rules:**
- **Unknown is never zero.** If you couldn't check something, record it as `unknown` — never invent a number and never record zero because data was missing.
- **Observed rows need substance:** a metric value, or qualitative notes describing exactly what you saw. "Seems fine" is not evidence.
- **Not found is a real result.** If you searched properly and found nothing, record `not_found` — that is decision-useful information, not a failure to hide.
- **Proxy data is capped.** CPCs and similar indirect signals can support a case but can never carry an approval alone. Approval requires observed unmet need (wait times, refusals, documented complaints) and observed economics (actual job values or quotes).
- Every row carries its geography. Evidence from Dallas proves nothing about Austin.
MD,
                    ],
                    [
                        'key'   => 'research.workflow',
                        'title' => 'The research workflow',
                        'type'  => 'read',
                        'body'  => <<<'MD'
**Lifecycle:** discovered → researching → review → approved/held/rejected → active.

**Your part as a researcher:**
1. You can only write on markets **assigned to you**. If a market isn't assigned, ask an admin — do not work around it.
2. Capture evidence first: provider interviews, public directories, manual checks. Automated runs supplement this — they never replace firsthand observation.
3. When evidence is sufficient, move the market to **review**. This automatically creates validation work in the queue.
4. **You never approve, hold, or reject.** Review outcomes belong to staff with the review capability. Attempting to self-approve is a serious violation.
5. Dry runs write nothing — use them to preview what a research run would do.

**What good research looks like:** dated, sourced, repeatable observations that a reviewer can verify. Volume of rows means nothing; verifiability means everything.
MD,
                    ],
                    [
                        'key'   => 'research.safety',
                        'title' => 'Research safety rules — acknowledge to continue',
                        'type'  => 'ack',
                        'ack_label' => 'I understand the evidence and sharing rules and will follow them on every market I research.',
                        'body'  => <<<'MD'
- Never fabricate evidence, demand figures, provider statements, or competitor data.
- Never present estimates as guaranteed demand — internally or externally.
- Share links are **sanitized but still sensitive**: they expire in 7 days, are not indexed, and must only be minted when there is a real business reason. Internal notes, source names, URLs, and staff identities must never reach external reports.
- Capability boundaries are hard rules: no review actions without the review capability, no writes on unassigned markets, no schedule changes without the schedule capability.
- When evidence contradicts a market you wanted to win, the evidence wins. Record it honestly — killing a bad market early is a success, not a failure.
MD,
                    ],
                ],
                'quiz' => [
                    [
                        'q' => 'You searched for provider wait-time data and found nothing usable. What do you record?',
                        'options' => [
                            'Nothing — no data means no row',
                            'A zero value so the report is complete',
                            'A not_found observation with the source you checked',
                            'An estimate based on a nearby city',
                        ],
                        'correct' => 2,
                    ],
                    [
                        'q' => 'What can approval NEVER rest on alone?',
                        'options' => [
                            'Provider interviews',
                            'Observed average job values',
                            'CPC proxy data and other indirect signals',
                            'Documented customer complaints',
                        ],
                        'correct' => 2,
                    ],
                    [
                        'q' => 'Who may approve a market?',
                        'options' => [
                            'Any researcher assigned to the market',
                            'Staff holding the markets.review capability, with mandatory rationale',
                            'Whoever ran the most research runs',
                            'Anyone, as long as evidence exists',
                        ],
                        'correct' => 1,
                    ],
                    [
                        'q' => 'You are not assigned to a market but have evidence for it. You…',
                        'options' => [
                            'Record it anyway — evidence helps everyone',
                            'Ask an admin for assignment first',
                            'Ask a colleague who is assigned to enter it under your name',
                            'Keep it in a personal spreadsheet until assigned',
                        ],
                        'correct' => 1,
                    ],
                    [
                        'q' => 'A share link recipient asks why the report lacks your internal notes and source names. The correct answer is…',
                        'options' => [
                            'A system bug — offer to paste the notes manually',
                            'Shared reports are deliberately sanitized; internal details never leave the building',
                            'The notes were deleted after review',
                            'Notes are only kept for 7 days like the link',
                        ],
                        'correct' => 1,
                    ],
                ],
            ],

            // ----------------------------------- GROWTH OPERATIONS --
            [
                'key'   => 'growth-operations',
                'title' => 'Growth operations: research → market → leads → revenue',
                'ref'   => 'Growth · Staff',
                'lessons' => [
                    [
                        'key'   => 'growth.pipeline',
                        'title' => 'The pipeline and what "truthful" means here',
                        'type'  => 'read',
                        'body'  => <<<'MD'
**Pipeline order:** Research → Approved Markets → Assets → Leads & Provider Matching → Sales → Production → Growth SEO → Orders. Nav matches this order left-to-right.

**Hard rules that protect the business:**
- A market is only `approved` after real evidence — search volume, competition, supplier capacity. Never approve on a hunch, and never mark a failed research run as zero demand: `unknown` is a real answer.
- One asset per approved market. Assets are neutral until staff publish them — a `draft` asset must never be served to the public.
- "Truthful" is literal: no invented demand numbers, no fake reviews, no ranking promises. If evidence is thin, the audit says so.
MD,
                    ],
                    [
                        'key'   => 'growth.research',
                        'title' => 'Research and market validation',
                        'type'  => 'read',
                        'body'  => <<<'MD'
**Research workflow** (`/staff/growth/markets`):
1. Register a candidate market — it lands as `discovered` and enters the research queue.
2. Run data adapters (keyword volume, local listings). Adapters can fail or return partial data — record the run honestly; a partial run keeps the market `discovered`.
3. Opportunity scoring combines demand vs. supplier capacity with versioned weights. The score explains itself — read the rationale, not just the number.
4. `approve` only when evidence supports it; `reject` with a reason otherwise. Rejected markets are not deleted — the record is the audit trail.

**Monetization recommendations** on the Expansion screen are proposals only — the system can never change prices itself. You review, accept, or reject; `applied` means a human did the change.
MD,
                    ],
                    [
                        'key'   => 'growth.leads',
                        'title' => 'Consumer leads, consent, and matching',
                        'type'  => 'read',
                        'body'  => <<<'MD'
**Consent is the gate.** Every lead carries a consent scope (`matching_provider` or `named_provider`). Never disclose contact details to a provider outside that scope, and never "hint" at a lead to recruit a provider.

- Leads with no eligible provider stay `pending` — they expire per policy. Do not force-match.
- Qualified leads sell **exclusively, once**. A disclosed (paid) lead can never be resold — the system enforces this; do not try to work around it.
- Consent withdrawal or privacy request: stop disclosure, route to the compliance queue, honor suppression.
- Branded (leased) assets route leads only to the named lessee — those leads never enter the general pool.
MD,
                    ],
                    [
                        'key'   => 'growth.leasing',
                        'title' => 'Leasing, redirects, and copy sales',
                        'type'  => 'read',
                        'body'  => <<<'MD'
**Leases** are staff-quoted, fixed-term (3/6/12 months), prepaid, no silent renewal. They activate only when the paid event AND the term start both hold; they expire at the exclusive end **at request time** — a dead cron never extends them.

**Overlay mode** keeps the asset on its KF host with the lessee's branding; **redirect mode** issues a verified 302 to the provider's own domain only. Verify every redirect destination before enabling — an unverified or changed destination falls back to neutral serving.

**Site copies** are independent drafts for the buyer — they carry no leads, no analytics, no tracking, and never the lease or host.
MD,
                    ],
                    [
                        'key'   => 'growth.seo',
                        'title' => 'Ethical SEO ops',
                        'type'  => 'read',
                        'body'  => <<<'MD'
**Approval is the control.** Recommendations (SEO or CRO) are proposed by audits, reviewed by staff, and applied with compare-and-swap — every published change keeps a rollback point. Stale drafts block publish until re-approved.

**Never:** fake reviews, Google Business Profile manipulation, keyword stuffing, doorway pages, or edits that bypass approval. Managed-SEO subscriptions entitle the same governed pipeline — more automation never means less review.

**Incomplete data is an answer.** GSC/rank/GA4 gaps show as `unknown` — never interpolate or double-count.
MD,
                    ],
                    [
                        'key'   => 'growth.disputes',
                        'title' => 'Disputes, refunds, and handoff',
                        'type'  => 'read',
                        'body'  => <<<'MD'
- Payment disputes and refunds land in the orders queue — reconcile before acting; never erase a paid right silently.
- A cancelled managed-SEO subscription ends entitlement at term end; the hosted website itself is unaffected.
- Paid work hands off to the production queue with the order id attached — production owns delivery, you own the audit trail.
- When in doubt about money or consent, escalate — the cost of asking is lower than the cost of a silent mistake.
MD,
                    ],
                ],
                'quiz' => [
                    [
                        'q' => 'A keyword adapter fails mid-run for a candidate market. The correct state is…',
                        'options' => [
                            'Zero demand — reject the market',
                            'Unknown/partial — the run is recorded honestly and the market stays discovered',
                            'Approved anyway so work can continue',
                            'Delete the market and retry',
                        ],
                        'correct' => 1,
                    ],
                    [
                        'q' => 'A paid lead has been disclosed to Provider A. A second provider wants to buy it. Correct?',
                        'options' => [
                            'Sell it again at a discount',
                            'Exclusive leads sell once — a disclosed lead can never be resold',
                            'Share the name but not the phone',
                            'Wait 30 days then resell',
                        ],
                        'correct' => 1,
                    ],
                    [
                        'q' => 'A lease expires tonight but the reconcile cron crashes. What happens to the asset?',
                        'options' => [
                            'The lease keeps serving until cron recovers',
                            'The site goes offline',
                            'Requests evaluate the term bounds directly — the neutral site resumes exactly at term end',
                            'The provider keeps the domain',
                        ],
                        'correct' => 2,
                    ],
                    [
                        'q' => 'A monetization recommendation looks profitable. Who applies it?',
                        'options' => [
                            'The system applies it at the next sweep',
                            'Only a human — recommendations are review-only and cannot self-apply',
                            'Any VA with staff access',
                            'It applies once three staff members view it',
                        ],
                        'correct' => 1,
                    ],
                    [
                        'q' => 'Which SEO action is always prohibited?',
                        'options' => [
                            'Publishing an approved title change with a rollback point',
                            'Adding fake reviews or keyword-stuffing a page',
                            'Pausing a managed-SEO target when the subscription ends',
                            'Recording an audit with incomplete rank data',
                        ],
                        'correct' => 1,
                    ],
                ],
            ],
        ];
    }

    /** One module by key, or null. */
    public static function find(string $key): ?array
    {
        foreach (self::all() as $m) {
            if ($m['key'] === $key) {
                return $m;
            }
        }
        return null;
    }

    /** Flat list of every lesson key in course order. */
    public static function lessonKeys(): array
    {
        $keys = [];
        foreach (self::all() as $m) {
            foreach ($m['lessons'] as $l) {
                $keys[] = $l['key'];
            }
        }
        return $keys;
    }

    /** The lesson row owning a lesson key ({module, lesson}) or null. */
    public static function lessonByKey(string $lessonKey): ?array
    {
        foreach (self::all() as $m) {
            foreach ($m['lessons'] as $l) {
                if ($l['key'] === $lessonKey) {
                    return ['module' => $m, 'lesson' => $l];
                }
            }
        }
        return null;
    }

    /** Map a tour key (the ?tour= value) back to its owning lesson key. */
    public static function lessonForTour(string $tourKey): ?string
    {
        foreach (self::all() as $m) {
            foreach ($m['lessons'] as $l) {
                if (($l['type'] ?? '') === 'tour'
                    && str_contains((string) ($l['tour_url'] ?? ''), 'tour=' . $tourKey)) {
                    return $l['key'];
                }
            }
        }
        return null;
    }
}
