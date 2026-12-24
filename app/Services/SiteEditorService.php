<?php

namespace App\Services;

use App\Templates\Manifest;
use App\Templates\Schema;
use App\Templates\VariantCapabilities;

/**
 * Shared multi-page site-editor logic.
 *
 * The customer editor (/account/site) and the scoped staff editor
 * (/staff/sites) both sanitize → draft_content via this service — one
 * implementation, no copy-paste drift. Callers resolve WHICH site to
 * load (session user vs staff_edit session); the service only ever
 * works on the site row it's handed.
 */
class SiteEditorService
{
    /** @var \CodeIgniter\Database\BaseConnection */
    private $db;

    public function __construct($db = null)
    {
        $this->db = $db ?: \Config\Database::connect();
    }

    /**
     * Load a site (user_templates + templates join) and its manifest.
     * Returns ['site' => ?array, 'manifest' => ?array] — manifest is
     * null for legacy-template sites the engine can't edit.
     */
    public function siteWithManifest(int $siteId): array
    {
        $site = $this->db->table('user_templates ut')
            ->select('ut.*, t.slug AS template_slug, t.name AS template_name, t.template_type, i.name AS industry_name')
            ->join('templates t', 't.id = ut.template_id')
            ->join('industries i', 'i.id = t.industry_id', 'left')
            ->where('ut.id', $siteId)
            ->get()->getRowArray();

        $manifest = null;
        $slug = (string) ($site['template_slug'] ?? '');
        if ($site && $slug !== '' && Manifest::exists($slug)) {
            try {
                $manifest = Manifest::load($slug);
            } catch (\Throwable $e) {
                log_message('error', 'SiteEditor: manifest load failed for ' . $slug . ' :: ' . $e->getMessage());
            }
        }
        return ['site' => $site ?: null, 'manifest' => $manifest];
    }

    /** Decoded working copy: draft_content when present, else content. */
    public function workingContent(array $site): array
    {
        $raw = $site['draft_content'] ?? null;
        $doc = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
        if (! is_array($doc)) {
            $doc = json_decode((string) ($site['content'] ?? ''), true);
        }
        return is_array($doc) ? $doc : [];
    }

    /** Clean layout overrides currently on the working doc. */
    public function workingLayout(array $content, ?array $manifest): array
    {
        if (empty($content['layout']) || ! is_array($content['layout']) || $manifest === null) {
            return [];
        }
        return Schema::sanitizeLayout($content['layout'], $manifest) ?: [];
    }

    /** Sanitize a posted content doc; merges in its layout overrides. */
    public function sanitizeDoc(array $doc, ?array $manifest): array
    {
        [$clean] = Schema::sanitize($doc);
        if ($manifest !== null) {
            $layout = Schema::sanitizeLayout((array) ($doc['layout'] ?? []), $manifest);
            if ($layout !== []) {
                $clean['layout'] = $layout;
            }
        }
        return $clean;
    }

    /** Persist a sanitized doc into draft_content (never touches content). */
    public function saveDraft(int $siteId, array $clean): void
    {
        $this->db->table('user_templates')->where('id', $siteId)->update([
            'draft_content' => json_encode($clean, JSON_UNESCAPED_UNICODE),
        ]);
    }

    /**
     * Structure-only save: order/hidden for one page, merged into the
     * working doc's layout overrides and written to draft_content.
     */
    public function saveLayout(array $site, ?array $manifest, string $page, $order, $hidden): void
    {
        $content = $this->workingContent($site);
        $in      = ['pages' => [$page => [
            'order'  => is_array($order) ? $order : [],
            'hidden' => is_array($hidden) ? $hidden : [],
        ]]];
        $clean   = $manifest !== null ? Schema::sanitizeLayout($in, $manifest) : [];

        if ($clean === []) {
            unset($content['layout']['pages'][$page]);
        } else {
            $content['layout']['pages'][$page] = $clean['pages'][$page];
        }
        if (empty($content['layout']['pages'])) {
            unset($content['layout']);
        }
        $this->saveDraft((int) $site['id'], $content);
    }

    /** Publish: sanitized draft working copy → live content. */
    public function publish(array $site, ?array $manifest): void
    {
        $doc   = $this->workingContent($site);
        $clean = $this->sanitizeDoc($doc, $manifest);
        $this->db->table('user_templates')->where('id', (int) $site['id'])->update([
            'content'       => json_encode($clean, JSON_UNESCAPED_UNICODE),
            'draft_content' => null,
            'status'        => 'published',
            'published_at'  => date('Y-m-d H:i:s'),
        ]);
    }

    /** Discard the draft working copy. */
    public function discard(array $site): void
    {
        $this->db->table('user_templates')->where('id', (int) $site['id'])->update([
            'draft_content' => null,
        ]);
    }

    /** Full-page iframe render of the working copy (preview mode). */
    public function renderFrame(array $site, string $page): string
    {
        return (new TemplateRenderer())->render(
            (string) $site['template_slug'],
            $this->workingContent($site),
            'preview',
            $page,
            ['features' => $this->previewFeatures($site), 'chat' => $this->chatSettings($site)]
        );
    }

    /** Parts for the in-place preview swap of a posted doc. */
    public function renderParts(array $site, array $clean, string $page): array
    {
        return (new TemplateRenderer())->renderParts(
            (string) $site['template_slug'],
            $clean,
            $page,
            ['features' => $this->previewFeatures($site), 'chat' => $this->chatSettings($site)]
        );
    }

    /** Preview renders showcase all plan features (same as funnel). */
    public function previewFeatures(array $site): array
    {
        $manifest = null;
        $slug = (string) ($site['template_slug'] ?? '');
        if ($slug !== '' && Manifest::exists($slug)) {
            $manifest = Manifest::load($slug);
        }
        $f = (new SiteFeatures($this->db))->for('pro', $manifest, ['blog', 'shop']);
        $chat = $this->chatSettings($site);
        if (isset($chat['enabled']) && ! $chat['enabled']) {
            $f['chat'] = false;
        }
        return $f;
    }

    /** Customer's chat widget config (KFChatbotData overrides). */
    public function chatSettings(array $site): array
    {
        return json_decode($site['chat_settings'] ?? '[]', true) ?: [];
    }

    /**
     * Editable pages: manifest pages minus parameterized detail routes.
     * Each entry carries its resolved section list (with variants) and
     * the fields the variant actually renders.
     */
    public function editablePages(array $manifest): array
    {
        $out = [];
        foreach (($manifest['pages'] ?? []) as $slug => $page) {
            if (str_contains((string) $slug, '{')) {
                continue; // detail pages get their structure from the manifest
            }
            $sections = [];
            foreach (($page['sections'] ?? []) as $entry) {
                $key     = is_array($entry) ? ($entry['section'] ?? '') : $entry;
                $variant = is_array($entry)
                    ? ($entry['variant'] ?? ($manifest['sections'][$key]['variant'] ?? 'default'))
                    : ($manifest['sections'][$key]['variant'] ?? 'default');
                if ($key === '' || ! Schema::has($key)) {
                    continue;
                }
                $sections[] = [
                    'key'     => $key,
                    'variant' => $variant,
                    'label'   => Schema::SECTIONS[$key]['label'] ?? ucfirst($key),
                    'fields'  => $this->fieldsFor($manifest, $key, $variant),
                ];
            }
            $out[(string) $slug] = [
                'slug'     => (string) $slug,
                'title'    => $page['title'] ?? ($slug === '' ? 'Home' : ucwords(str_replace('-', ' ', (string) $slug))),
                'nav'      => (bool) ($page['nav'] ?? ($slug !== '')),
                'sections' => $sections,
            ];
        }
        return $out;
    }

    /**
     * Fields one section entry renders — manifest 'fields' filter first,
     * VariantCapabilities as the fallback, same rule as BuilderSteps.
     */
    private function fieldsFor(array $manifest, string $section, string $variant): array
    {
        $used = $manifest['sections'][$section]['fields'] ?? null;
        $caps = VariantCapabilities::for($section, $variant) ?? [];
        if ($used === null && isset($caps['fields'])) {
            $used = $caps['fields'];
        }
        $out = [];
        foreach (Schema::fields($section) as $name => $def) {
            if ($used !== null && ! in_array($name, $used, true)) {
                continue;
            }
            if (($def['type'] ?? '') === 'items' && isset($caps['item_fields'])) {
                $def['fields'] = array_intersect_key($def['fields'] ?? [], array_flip($caps['item_fields']));
            }
            $out[] = ['path' => "{$section}.{$name}", 'def' => $def];
        }
        return $out;
    }
}
