<?php

namespace App\Academy;

/**
 * Operating-system constants from the blueprint: the two-hour schedule,
 * daily checklists, weekly cadence/targets, the 30-day arc and the
 * founder setup checklist. Content lives in code — deploy to change.
 */
class Targets
{
    /** §4 — the two-hour weekday schedule blocks. */
    public static function schedule(): array
    {
        return [
            ['start' => 0,   'end' => 20,  'action' => 'Reply to warm leads, customers and overdue follow-ups', 'deliverable' => 'Every urgent conversation answered or assigned'],
            ['start' => 20,  'end' => 45,  'action' => 'Research 5–8 candidates (Instagram / Facebook / Google)', 'deliverable' => '5–8 CRM records or justified rejections'],
            ['start' => 45,  'end' => 70,  'action' => 'Send 4–6 personalized, permitted first contacts', 'deliverable' => 'Logged messages and next-action dates'],
            ['start' => 70,  'end' => 105, 'action' => 'Qualify warm replies; one approved preview or production work', 'deliverable' => 'Preview / checkout / production progress'],
            ['start' => 105, 'end' => 120, 'action' => 'Update CRM, schedule follow-ups, submit report', 'deliverable' => 'Clean pipeline and daily report'],
        ];
    }

    /** §5 — opening checklist items (keys are stable for va_checklist_runs). */
    public static function openingChecklist(): array
    {
        return [
            'Reviewed assigned lead and customer queues',
            'Answered overnight messages (purchase/delivery questions first)',
            'Checked follow-up dates and do-not-contact status',
            'Checked pending previews, checkout links, payments and build tasks',
            'Confirmed approved prices, templates and campaign restrictions',
            'Recorded today\'s priority 3 tasks',
        ];
    }

    /** §6 — closing checklist items. */
    public static function closingChecklist(): array
    {
        return [
            'Every message and reply recorded with channel and timestamp',
            'Every active prospect has an owner, stage, next action and date',
            'No prospect contacted after opting out',
            'All preview promises and deadlines documented',
            'Paid customers moved only after Stripe-confirmed payment',
            'Escalations and blockers sent to founder',
            'Daily report submitted',
        ];
    }

    /** §7 — weekday focus. Index = PHP 'N' day (1=Mon … 5=Fri). */
    public static function weeklyCadence(): array
    {
        return [
            1 => 'Review pipeline, referral requests, select 20–30 research candidates and confirm niche.',
            2 => 'Research + personalized outreach + follow-ups; prepare requested demos.',
            3 => 'Continue outreach; post one educational example; resolve warm-lead questions.',
            4 => 'Deliver previews, send accurate pricing and checkout links; reach out to approved partners.',
            5 => 'Follow-ups, case-study or educational post, weekly metrics, learnings and next-week experiments.',
        ];
    }

    /**
     * §7 — initial weekly targets (experiments, not benchmarks).
     * key => [label, min, max|null]
     */
    public static function weeklyTargets(): array
    {
        return [
            'researched'      => ['label' => 'Prospects researched',        'min' => 25, 'max' => 40],
            'first_contacts'  => ['label' => 'Personalized first contacts', 'min' => 20, 'max' => 30],
            'conversations'   => ['label' => 'Genuine conversations',       'min' => 3,  'max' => 5],
            'previews'        => ['label' => 'Requested previews',          'min' => 1,  'max' => 3],
            'paid'            => ['label' => 'Paid customers (stretch)',    'min' => 1,  'max' => null],
        ];
    }

    /** §39 — first-30-days weekly deliverables. Index 0 = week 1. */
    public static function thirtyDayWeeks(): array
    {
        return [
            'Week 1 — Setup: validate catalog/prices, account access, email compliance footer, CRM fields, 3 beauty templates, approved outreach, 30 prospects, 1 landing page.',
            'Week 2 — Test: send permitted personalized messages, log every reply, publish 2 useful posts, deliver requested previews, inspect message performance.',
            'Week 3 — Convert: continue strongest niche, test one adjacent niche, follow up with interested prospects, send checkout links and move paid work to production.',
            'Week 4 — Optimize: publish permissioned case study, solicit referrals, audit funnel by stage, compare niche economics and select next month\'s plan.',
        ];
    }

    /** §39 — the founder's Friday review prompts. */
    public static function fridayPrompts(): array
    {
        return [
            'What generated qualified conversations?',
            'What converted?',
            'What failed?',
            'What do customers keep asking?',
            'What should change next week?',
        ];
    }

    /** §42 — founder setup checklist (admin-only, on the Academy admin page). */
    public static function founderChecklist(): array
    {
        return [
            'Confirm live plans, one-time template prices, recurring charges and approved promotions',
            'Confirm which templates and features are currently production-ready',
            'Provide authorized business email/social accounts and brand assets',
            'Configure compliant email footer, mailing address, unsubscribe and suppression list',
            'Configure CRM lead ownership, outreach fields and VA capabilities',
            'Confirm preview authorization and customer media rights procedure',
            'Confirm production task queue and Stripe webhook handoff',
            'Provide escalation channel and response-time expectations',
            'Review and approve the first 10 personalized outbound messages',
            'Meet for 15 minutes every Friday to review metrics and blockers',
        ];
    }

    /** §36 — daily-report metric field definitions {key,label,source}. */
    public static function reportFields(): array
    {
        return [
            ['key' => 'candidates_reviewed', 'label' => 'Candidates reviewed',       'source' => 'manual'],
            ['key' => 'leads_added',         'label' => 'Qualified leads added',     'source' => 'auto'],
            ['key' => 'niche',               'label' => 'Niche worked today',        'source' => 'manual_text'],
            ['key' => 'dms',                 'label' => 'New personalized DMs',      'source' => 'manual'],
            ['key' => 'emails',              'label' => 'Emails sent',               'source' => 'auto'],
            ['key' => 'community',           'label' => 'Community interactions',    'source' => 'manual'],
            ['key' => 'followups',           'label' => 'Follow-ups sent',           'source' => 'auto'],
            ['key' => 'replies_total',       'label' => 'Replies received — total',  'source' => 'manual'],
            ['key' => 'replies_positive',    'label' => 'Replies — positive',        'source' => 'manual'],
            ['key' => 'replies_negative',    'label' => 'Replies — negative',        'source' => 'manual'],
            ['key' => 'opt_outs',            'label' => 'Opt-outs',                  'source' => 'manual'],
            ['key' => 'qualified_convos',    'label' => 'Qualified conversations',   'source' => 'manual'],
            ['key' => 'previews_requested',  'label' => 'Previews requested',        'source' => 'manual'],
            ['key' => 'previews_delivered',  'label' => 'Previews delivered',        'source' => 'auto'],
            ['key' => 'checkout_links',      'label' => 'Checkout links sent',       'source' => 'auto'],
            ['key' => 'quotes_issued',       'label' => 'Growth quotes issued',      'source' => 'auto'],
            ['key' => 'client_access',       'label' => 'Client access issued',      'source' => 'auto'],
            ['key' => 'sales',               'label' => 'Stripe-confirmed sales',    'source' => 'auto'],
            ['key' => 'revenue',             'label' => 'Verified revenue ($)',      'source' => 'manual'],
            ['key' => 'prod_started',        'label' => 'Site builds started',       'source' => 'auto'],
            ['key' => 'prod_completed',      'label' => 'Site builds completed',     'source' => 'auto'],
            ['key' => 'prod_waiting',        'label' => 'Site builds blocked',       'source' => 'auto'],
        ];
    }

    /** §37 — scorecard formulas {key,label,formula}. */
    public static function scorecardFormulas(): array
    {
        return [
            ['key' => 'response_rate',       'label' => 'Response rate',          'formula' => 'Unique responding / unique contacted'],
            ['key' => 'positive_rate',       'label' => 'Positive-interest rate', 'formula' => 'Positive responders / unique contacted'],
            ['key' => 'preview_acceptance',  'label' => 'Preview acceptance',     'formula' => 'Previews requested / qualified conversations'],
            ['key' => 'preview_to_paid',     'label' => 'Preview-to-paid',        'formula' => 'Paid customers / prospects sent preview'],
            ['key' => 'prospect_to_paid',    'label' => 'Prospect-to-paid',       'formula' => 'Paid customers / unique contacted'],
            ['key' => 'revenue_per_hour',    'label' => 'Revenue per VA hour',    'formula' => 'Confirmed attributable revenue / VA hours'],
            ['key' => 'site_activation',     'label' => 'Site activation',        'formula' => 'Published sites / paid customers eligible'],
        ];
    }
}
