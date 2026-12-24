<?php

namespace App\Academy;

/**
 * Copy-ready message library — blueprint Part IV (§13–26).
 * [placeholders] are filled in the UI; first-contact scripts carry
 * word_min/word_max so the editor shows live guidance.
 */
class Scripts
{
    /** Grouped script list: group => scripts[{key,title,body,hints?}]. */
    public static function all(): array
    {
        return [
            'First contact' => [
                [
                    'key'   => 'ig-braider',
                    'title' => 'Instagram — braider or stylist',
                    'body'  => "Hey [name]! I saw your [specific recent style/service] — the [true detail] stood out. I work with KF Digitals, helping independent stylists put services, galleries, policies and booking links into one professional website. I noticed [verified gap]. Would you be open to seeing a relevant design example?",
                    'word_min' => 40, 'word_max' => 90,
                ],
                [
                    'key'   => 'ig-nail-lash',
                    'title' => 'Instagram — nail or lash artist',
                    'body'  => "Hi [name], your [specific recent work] looks great. I'm with KF Digitals. We help independent beauty businesses present their services, work and booking information on a branded website. I noticed [verified observation]. Would a quick example be useful?",
                    'word_min' => 40, 'word_max' => 90,
                ],
                [
                    'key'   => 'ig-baker',
                    'title' => 'Instagram — baker or decorator',
                    'body'  => "Hi [name], I came across your [specific cake/decor project]. Do customers usually find your prices and order instructions through posts or DMs? I work with KF Digitals; we make sites that organize galleries, packages and inquiries. Would you like to see a relevant example?",
                    'word_min' => 40, 'word_max' => 90,
                ],
                [
                    'key'   => 'email-first',
                    'title' => 'Email first contact',
                    'body'  => "Subject: Website idea for [business name]\n\nHi [name], I found [business] while researching [service] in [city]. I noticed [verified observation]. KF Digitals builds websites that bring service details, photos and booking links into one place, without replacing the tools you already use. Would a quick example be helpful?\n\n— [VA name], KF Digitals, kfdigitals.com\n[approved business postal address + commercial disclosure + unsubscribe mechanism]",
                    'word_min' => 40, 'word_max' => 90,
                ],
            ],
            'Qualification & previews' => [
                [
                    'key'   => 'warm-qualify',
                    'title' => 'Warm response / qualification',
                    'body'  => "Thanks for replying! What do you most want a website to do: show your work, explain prices and policies, collect inquiries, or send people to your current booking page? What do you use today?",
                ],
                [
                    'key'   => 'preview-permission',
                    'title' => 'Preview permission',
                    'body'  => "Based on [their stated goal], I can prepare a sample using one of our existing designs. It will be a private demonstration, not your published website. Would you like me to put one together? Please only send images or branding you have permission to use.",
                ],
                [
                    'key'   => 'preview-delivery',
                    'title' => 'Preview delivery',
                    'body'  => "Here's the preview we discussed: [approved preview URL]. I organized [agreed elements] around your goal of [goal]. It's a draft, not a live official business site. Does the layout fit your brand, or would you change anything?",
                ],
            ],
            'Closing' => [
                [
                    'key'   => 'checkout',
                    'title' => 'Closing and checkout',
                    'body'  => "Based on your goal of [goal], [actual package] looks like the best fit. It includes [verified features]. The itemized cost is [one-time amount] plus [recurring amount and billing frequency], with [domain/add-on details]. If you'd like to proceed, here's the secure checkout: [catalog-generated link].",
                ],
            ],
            'Objections' => [
                [
                    'key'   => 'obj-booking-tool',
                    'title' => 'Objection — already using StyleSeat or Linktree',
                    'body'  => "That makes sense; you can keep your current booking service. Your website would be a branded home for your services, gallery, policies and FAQs, with a button linking to your existing booking page. Would seeing that side by side help?",
                ],
                [
                    'key'   => 'obj-price',
                    'title' => 'Objection — price',
                    'body'  => "I understand. We should only recommend something that fits your budget and needs. Is the concern the one-time setup, the monthly cost, or both? I can explain the actual available packages and what each includes — no pressure.",
                ],
            ],
            'Follow-ups & referrals' => [
                [
                    'key'   => 'preview-followup',
                    'title' => 'Follow-up on a requested preview',
                    'body'  => "Hi [name], just checking in on the preview: [link]. Did it match what you pictured for [business]? Happy to answer any questions, or leave it there if the timing isn't right?",
                ],
                [
                    'key'   => 'final-followup',
                    'title' => 'Final follow-up',
                    'body'  => "Hi [name], I'll close out my follow-up for now. If a website becomes a priority later, you can find us at kfdigitals.com. Best wishes with [business].",
                ],
                [
                    'key'   => 'referral',
                    'title' => 'Referral request after successful delivery',
                    'body'  => "Thanks for working with KF Digitals! If you know another business owner who could use a better website, we'd appreciate an introduction. Only share their contact details with their permission, or feel free to forward our link yourself.",
                ],
                [
                    'key'   => 'partner',
                    'title' => 'Partner outreach',
                    'body'  => "Hi [name], I noticed you work with [salon suites/beauty students/business owners]. KF Digitals helps independent providers launch professional websites with portfolios, services and booking links. Would you be open to exploring a useful website resource or approved referral arrangement for your community?",
                ],
            ],
        ];
    }

    /** Flat list of every script (group retained on each row). */
    public static function flat(): array
    {
        $out = [];
        foreach (self::all() as $group => $scripts) {
            foreach ($scripts as $s) {
                $s['group'] = $group;
                $out[] = $s;
            }
        }
        return $out;
    }
}
