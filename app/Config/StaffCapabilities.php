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
        // ---- Phase 3 — growth platform (docs/growth/ARCHITECTURE.md §capability list).
        // Declared for the grant workflow; enforcement lands per growth phase.
        // Grant only specific scopes — Muse defaults exclude billing, secret access,
        // raw lead export, budget raises, publish/lease/refund.
        'markets.view' => [
            'label'       => 'View markets',
            'description' => 'See market records, scores and evidence.',
            'phase'       => 3,
        ],
        'markets.research' => [
            'label'       => 'Research markets',
            'description' => 'Trigger and record market research runs and evidence.',
            'phase'       => 3,
        ],
        'markets.review' => [
            'label'       => 'Review markets',
            'description' => 'Approve, hold or reject researched markets.',
            'phase'       => 3,
        ],
        'research.manage_schedules' => [
            'label'       => 'Manage research schedules',
            'description' => 'Configure recurring research schedules.',
            'phase'       => 3,
        ],
        'workitems.view' => [
            'label'       => 'View growth work queue',
            'description' => 'See validation, verification and follow-up work items.',
            'phase'       => 3,
        ],
        'workitems.manage' => [
            'label'       => 'Work the growth queue',
            'description' => 'Claim, progress, block and resolve growth work items.',
            'phase'       => 3,
        ],
        'assets.view' => [
            'label'       => 'View market assets',
            'description' => 'See KF-owned market assets and lifecycle state.',
            'phase'       => 3,
        ],
        'assets.edit' => [
            'label'       => 'Edit market assets',
            'description' => 'Edit neutral asset drafts and content.',
            'phase'       => 3,
        ],
        'assets.publish' => [
            'label'       => 'Publish market assets',
            'description' => 'Publish or retire market assets.',
            'phase'       => 3,
        ],
        'assets.lease' => [
            'label'       => 'Manage asset leases',
            'description' => 'Create and manage lease contracts on market assets.',
            'phase'       => 3,
        ],
        'providers.view' => [
            'label'       => 'View providers',
            'description' => 'See provider profiles and market coverage.',
            'phase'       => 3,
        ],
        'providers.verify' => [
            'label'       => 'Verify providers',
            'description' => 'Verify provider identity, credentials and capacity.',
            'phase'       => 3,
        ],
        'consumer_leads.view' => [
            'label'       => 'View consumer leads',
            'description' => 'See consumer demand leads (scoped visibility).',
            'phase'       => 3,
        ],
        'consumer_leads.qualify' => [
            'label'       => 'Qualify consumer leads',
            'description' => 'Verify and qualify consumer demand leads.',
            'phase'       => 3,
        ],
        'consumer_leads.route' => [
            'label'       => 'Route consumer leads',
            'description' => 'Match qualified leads to provider capacity.',
            'phase'       => 3,
        ],
        'growth_orders.view' => [
            'label'       => 'View growth orders',
            'description' => 'See growth commerce orders and payment state.',
            'phase'       => 3,
        ],
        'growth_orders.manage' => [
            'label'       => 'Manage growth orders',
            'description' => 'Operate growth order fulfillment and review.',
            'phase'       => 3,
        ],
        'growth_orders.refund' => [
            'label'       => 'Refund growth orders',
            'description' => 'Issue refunds on growth orders.',
            'phase'       => 3,
        ],
        'growth_seo.view' => [
            'label'       => 'View growth SEO',
            'description' => 'See SEO/CRO targets, metrics and recommendations.',
            'phase'       => 3,
        ],
        'growth_seo.propose' => [
            'label'       => 'Propose SEO/CRO changes',
            'description' => 'Draft SEO and CRO recommendations.',
            'phase'       => 3,
        ],
        'growth_seo.approve' => [
            'label'       => 'Approve SEO/CRO changes',
            'description' => 'Approve SEO/CRO recommendations for publishing.',
            'phase'       => 3,
        ],
        'growth_seo.publish' => [
            'label'       => 'Publish SEO/CRO changes',
            'description' => 'Publish approved SEO/CRO revisions.',
            'phase'       => 3,
        ],
        'growth_catalog.manage' => [
            'label'       => 'Manage growth catalog',
            'description' => 'Create and maintain growth catalog products and pricing.',
            'phase'       => 3,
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
