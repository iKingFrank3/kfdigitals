<?php

namespace App\Services;

/**
 * Done-for-you SEO fulfillment definition.
 *
 * The checklist IS the product — every item is a deliverable the
 * customer paid for. Staff cannot close a dfy-seo purchase until each
 * one is checked, and closing it emails the customer the review-routine
 * handout. No item here is a ranking promise; they are all concrete,
 * verifiable work.
 */
class DfySeo
{
    /** key => staff-facing deliverable label. */
    public const ITEMS = [
        'titles'       => 'Page titles written for every page',
        'descriptions' => 'Meta descriptions written (home + key pages)',
        'alts'         => 'Alt text filled on all photos',
        'prices'       => 'Service prices added where the customer provided them',
        'nap'          => 'Name, address, phone and hours match the Google Business Profile exactly',
        'gsc'          => 'Search Console verified and sitemap submitted',
        'ga4'          => 'Analytics (GA4) installed',
        'handout'      => 'Review-routine handout ready to send',
    ];

    /** True when every deliverable is checked off in fulfillment_json. */
    public static function complete(?array $fulfillment): bool
    {
        foreach (array_keys(self::ITEMS) as $k) {
            if (empty($fulfillment[$k])) {
                return false;
            }
        }
        return true;
    }

    /**
     * The review-routine handout emailed to the customer on completion.
     * Honest review acquisition — ask everyone, never filter, never pay.
     */
    public static function handout(string $bizName): string
    {
        $biz = $bizName !== '' ? $bizName : 'your business';
        return "Hi — your SEO setup is complete. Here's what we did and how to keep it working.\n\n"
            . "WHAT WE DID\n"
            . "• Wrote page titles and descriptions for your pages — the lines Google shows in results.\n"
            . "• Added alt text to your photos and prices to your services.\n"
            . "• Matched your name, address, phone and hours to your Google Business Profile.\n"
            . "• Verified your site in Google Search Console and submitted your sitemap.\n"
            . "• Installed analytics so you can see how many people visit.\n\n"
            . "THE ONE HABIT THAT MOVES THE NEEDLE: REVIEWS\n"
            . "For a local business like {$biz}, steady honest reviews matter more than anything else.\n\n"
            . "1. Ask every customer, right after the job. In person works best: \"If you were happy with the work, a Google review really helps us out.\"\n"
            . "2. Send the link while it's fresh. Your review link is in your site editor (Brand & look → Review link). Text or email it the same day.\n"
            . "3. Reply to every review — a short thank-you for good ones, a calm helpful reply to bad ones. Future customers read your replies.\n"
            . "4. Never pay for reviews, never offer discounts for them, and never only ask the customers you expect to be happy. Google removes incentivized reviews and can suspend profiles over it — and asking everyone is what makes the rating honest.\n\n"
            . "WHAT NOT TO EXPECT\n"
            . "Nobody can promise a #1 ranking, and you should distrust anyone who does. What you now have is everything Google asks for, done properly — rankings follow from that plus reviews over weeks and months, not days.\n\n"
            . "Questions? Reply to this email and we'll help.";
    }
}
