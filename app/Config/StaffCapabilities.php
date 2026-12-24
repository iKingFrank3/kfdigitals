<?php

namespace App\Config;

/**
 * Per-user staff capability registry.
 *
 * VAs hold rows in `staff_capabilities` keyed by the constants below;
 * admins pass every check implicitly. `phase` marks rollout stage —
 * phase-2 capabilities are declared so the model supports them but
 * nothing enforces them yet (baseline staff pages stay open).
 */
class StaffCapabilities
{
    /** Capability => metadata. */
    private const REGISTRY = [
        // ---- Phase 1 — VA revenue operations --------------------------------
        'leads.manage' => [
            'label'       => 'Manage leads',
            'description' => 'Create leads and move owned/unowned leads through the pipeline.',
            'phase'       => 1,
        ],
        'leads.assign' => [
            'label'       => 'Assign lead owners',
            'description' => 'Change lead ownership. Admin-only in Phase 1.',
            'phase'       => 1,
        ],
        'leads.interactions' => [
            'label'       => 'Log interactions',
            'description' => 'Record calls, emails, meetings and notes on owned leads.',
            'phase'       => 1,
        ],
        'sites.create_preview' => [
            'label'       => 'Create site previews',
            'description' => 'Mint a builder draft for a lead and share the /create link.',
            'phase'       => 1,
        ],
        'sites.edit_assigned' => [
            'label'       => 'Edit assigned sites',
            'description' => 'Scoped editor session into an assigned customer\'s site (no publish).',
            'phase'       => 1,
        ],
        'sites.submit_review' => [
            'label'       => 'Submit for review',
            'description' => 'Mark a site ready for the customer to review and publish.',
            'phase'       => 1,
        ],
        'checkout.create_link' => [
            'label'       => 'Create checkout links',
            'description' => 'Produce a /checkout link from a live draft at catalog prices.',
            'phase'       => 1,
        ],
        'production.view_assigned' => [
            'label'       => 'View production queue',
            'description' => 'See own production tasks.',
            'phase'       => 1,
        ],
        'production.manage_assigned' => [
            'label'       => 'Manage production tasks',
            'description' => 'Update status, notes and missing-assets on own tasks.',
            'phase'       => 1,
        ],
        'customers.communicate' => [
            'label'       => 'Contact customers',
            'description' => 'Record or send contact from an assigned customer context.',
            'phase'       => 1,
        ],
        // ---- Phase 2 — declared, not yet enforced ---------------------------
        'customers.view' => [
            'label'       => 'View customers',
            'description' => 'Customer directory and detail pages.',
            'phase'       => 2,
        ],
        'inbox.manage' => [
            'label'       => 'Manage inbox',
            'description' => 'Triage shared inbox threads.',
            'phase'       => 2,
        ],
        'funnel.view' => [
            'label'       => 'View funnel',
            'description' => 'Funnel analytics pages.',
            'phase'       => 2,
        ],
        'reports.view' => [
            'label'       => 'View reports',
            'description' => 'Staff activity and pipeline reports (own stats for VAs).',
            'phase'       => 2,
        ],
    ];

    /** Full registry: capability => {label, description, phase}. */
    public static function all(): array
    {
        return self::REGISTRY;
    }

    /** Capabilities enforced/grantable in Phase 1. */
    public static function phase(int $phase = 1): array
    {
        return array_keys(array_filter(self::REGISTRY, static fn ($m) => (int) $m['phase'] === $phase));
    }

    /** Whether a capability key exists in the registry. */
    public static function exists(string $cap): bool
    {
        return isset(self::REGISTRY[$cap]);
    }

    /**
     * Default grant set for existing/new VAs: every Phase-1 capability
     * except leads.assign (ownership changes stay admin-controlled).
     */
    public static function defaultVaSet(): array
    {
        return array_values(array_diff(self::phase(1), ['leads.assign']));
    }
}
