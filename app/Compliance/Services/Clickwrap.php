<?php

namespace App\Compliance\Services;

/**
 * Canonical clickwrap language — ONE source of truth.
 *
 * The exact string next to the checkbox is what goes into evidence, so
 * the renderer (view partial) and the recorder (controllers) must produce
 * identical text. Never hand-write consent sentences in views.
 */
class Clickwrap
{
    /**
     * Plain-text consent sentence for a touchpoint — this exact string is
     * stored in user_legal_acceptances.consent_text as evidence.
     */
    public static function text(string $touchpoint): string
    {
        return match ($touchpoint) {
            'checkout' => 'I agree to the KF Digitals Terms of Service, acknowledge the Privacy Policy, and accept the Subscription Terms including the Refund & Cancellation Policy.',
            default    => 'I agree to the KF Digitals Terms of Service and acknowledge the Privacy Policy.',
        };
    }

    /**
     * Linked-label HTML for the checkbox — same sentence as text(), with
     * document titles hyperlinked (target _blank so the builder flow is
     * never interrupted).
     */
    public static function label(string $touchpoint): string
    {
        $a = static fn (string $path, string $title): string =>
            '<a href="' . $path . '" target="_blank" rel="noopener" class="text-brand-400 underline hover:text-brand-300">' . $title . '</a>';

        if ($touchpoint === 'checkout') {
            return 'I agree to the KF Digitals ' . $a('/terms', 'Terms of Service')
                . ', acknowledge the ' . $a('/privacy', 'Privacy Policy')
                . ', and accept the ' . $a('/subscription-terms', 'Subscription Terms')
                . ' including the ' . $a('/refund-policy', 'Refund &amp; Cancellation Policy') . '.';
        }
        return 'I agree to the KF Digitals ' . $a('/terms', 'Terms of Service')
            . ' and acknowledge the ' . $a('/privacy', 'Privacy Policy') . '.';
    }

    /**
     * Recurring-payment authorization disclosure — built per-order so the
     * evidence contains the exact amounts, interval, trial and first-
     * charge date the customer saw. ROSCA/ARL-grade disclosure:
     * amount, frequency, duration-until-cancel, cancel method, effect.
     *
     *   $money '12.00'-style decimal strings; $firstChargeDate 'Y-m-d'.
     */
    public static function recurringDisclosure(string $amount, string $interval, int $trialDays, ?string $firstChargeDate): string
    {
        $per = $interval === 'year' ? 'year' : 'month';
        $s = 'I authorize KF Digitals LLC to charge my payment method $' . $amount . ' per ' . $per
            . ' on an automatically renewing basis until I cancel.';
        if ($trialDays > 0 && $firstChargeDate) {
            $s .= ' My ' . $trialDays . '-day free trial ends and the first recurring charge of $' . $amount
                . ' occurs on ' . date('F j, Y', strtotime($firstChargeDate)) . '.';
        } else {
            $s .= ' The first charge occurs today and renewals occur automatically every ' . $per . ' thereafter.';
        }
        $s .= ' I can cancel any time online in my account dashboard or by emailing contact@kfdigitals.com;'
            . ' cancellation takes effect at the end of the current paid period and my website stays live'
            . ' on the free Starter plan. I agree to the Subscription Terms and Refund & Cancellation Policy.';
        return $s;
    }

    /** Fixed consent text for upload-rights confirmation. */
    public static function uploadRights(): string
    {
        return 'I own or have permission to use the images, logos, and other content I upload, including any required releases from identifiable people.';
    }
}
