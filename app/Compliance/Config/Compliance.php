<?php

namespace App\Compliance\Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Compliance product profile for KF Digitals — website builder.
 *
 * Everything product-specific lives here so the module can be extracted
 * into kfdigitals/saas-compliance and reconfigured per app (guestbook,
 * marketplace, AI products get their own profiles). Values may be
 * overridden with env keys: compliance.entityName etc.
 *
 * NOT legal advice — the seeded policy text is a careful draft that must
 * be reviewed by an attorney before it is relied on (the readiness gate
 * reminds production of this until legalReviewedAt is set).
 */
class Compliance extends BaseConfig
{
    // ---- Legal entity -------------------------------------------------
    /** Exact legal entity name as registered. */
    public string $entityName = 'KF Digitals LLC';

    /** Mailing address used in policies and required copyright notices. */
    public string $entityAddress = 'East St. Louis, IL 62205';

    /** Support/contact email published in policies. */
    public string $contactEmail = 'contact@kfdigitals.com';

    /** Governing state for jurisdiction + subscription-law framing. */
    public string $governingState = 'Illinois';

    /** DMCA designated agent. Register with the Copyright Office at
     *  dmca.copyright.gov — the readiness gate warns until this is
     *  marked registered. */
    public string $dmcaAgentName  = 'KF Digitals LLC';
    public string $dmcaAgentEmail = 'contact@kfdigitals.com';

    /** Set by ops once the DMCA agent is registered with the Copyright
     *  Office — readiness stops warning. */
    public bool $dmcaRegistered = false;

    /** ISO date an attorney last reviewed the policies; empty = pending. */
    public string $legalReviewedAt = '';

    // ---- Documents ----------------------------------------------------
    /** Document slugs enabled for this product, in footer order.
     *  Other products disable or extend entries. */
    public array $documents = [
        'terms'              => ['title' => 'Terms of Service',            'path' => '/terms'],
        'privacy'            => ['title' => 'Privacy Policy',              'path' => '/privacy'],
        'subscription-terms' => ['title' => 'Subscription Terms',          'path' => '/subscription-terms'],
        'refund-policy'      => ['title' => 'Refund & Cancellation',       'path' => '/refund-policy'],
        'acceptable-use'     => ['title' => 'Acceptable Use',              'path' => '/acceptable-use'],
        'cookie-policy'      => ['title' => 'Cookie Policy',               'path' => '/cookie-policy'],
        'accessibility'      => ['title' => 'Accessibility',               'path' => '/accessibility'],
        'copyright'          => ['title' => 'Copyright & DMCA',            'path' => '/copyright'],
    ];

    /** Documents whose CURRENT version must be accepted at clickwrap
     *  touchpoints. Key = touchpoint, value = doc slugs. */
    public array $requiredAcceptances = [
        'save'          => ['terms', 'privacy'],
        'checkout'      => ['terms', 'privacy', 'subscription-terms', 'refund-policy'],
        'set_password'  => ['terms', 'privacy'],
        'reaccept'      => ['terms'],
    ];

    // ---- Subscription disclosures --------------------------------------
    /** Days before trial end to send the reminder email. */
    public int $trialReminderDaysBefore = 3;

    /** Renewal notice windows (days before charge) by billing interval. */
    public array $renewalNoticeDays = ['month' => 0, 'year' => 30];

    // ---- Privacy -------------------------------------------------------
    /** Days staff have to complete a privacy request before overdue. */
    public int $privacyRequestDueDays = 30;

    // ---- Environment overrides ----------------------------------------
    public function __construct()
    {
        parent::__construct();
        foreach ([
            'entityName', 'entityAddress', 'contactEmail', 'governingState',
            'dmcaAgentName', 'dmcaAgentEmail', 'legalReviewedAt',
        ] as $key) {
            $v = env('compliance.' . $key);
            if (is_string($v) && $v !== '') {
                $this->{$key} = $v;
            }
        }
        if (env('compliance.dmcaRegistered') !== null) {
            $this->dmcaRegistered = (bool) env('compliance.dmcaRegistered');
        }
    }

    /** Interpolate entity placeholders in policy seed text. */
    public function interpolate(string $body): string
    {
        return strtr($body, [
            '{{entity}}'      => $this->entityName,
            '{{address}}'     => $this->entityAddress,
            '{{email}}'       => $this->contactEmail,
            '{{state}}'       => $this->governingState,
            '{{dmca_agent}}'  => $this->dmcaAgentName,
            '{{dmca_email}}'  => $this->dmcaAgentEmail,
        ]);
    }
}
