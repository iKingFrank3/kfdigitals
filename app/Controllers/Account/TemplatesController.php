<?php

namespace App\Controllers\Account;

use App\Templates\Manifest;
use App\Templates\Schema;

/**
 * /account/templates — in-portal template picker.
 * Same-type switches are free: preset seeds the content with the
 * customer's brand/seo carried over, and the change goes live at once
 * (kept consistent: template_id + content + draft move together so the
 * live site never renders new-manifest markup against old content).
 * Landing→full jumps still go through the paid upgrade checkout.
 */
class TemplatesController extends AccountBase
{
    /** GET /account/templates */
    public function index()
    {
        if (! $this->site) {
            return $this->response->setBody($this->noSiteView('templates', 'Templates | KF Digitals'));
        }
        return $this->response->setBody($this->accountView('templates', [
            'templates' => $this->available(),
            'currentId' => (int) $this->site['template_id'],
            'siteType'  => (string) ($this->site['template_type'] ?? 'landing-page'),
            'newSite'   => $this->request->getGet('new') === '1',
            'plans'     => $this->db->table('hosting_plans')->where('is_active', 1)
                ->orderBy('price_cents', 'ASC')->get()->getResultArray(),
        ], 'templates', 'Templates | KF Digitals'));
    }

    /** POST /account/templates/switch — {template_id} */
    public function switch()
    {
        if (! $this->site) {
            return $this->bad('No site', 404);
        }
        $tplId = (int) $this->request->getPost('template_id');
        $tpl   = $this->db->table('templates')->where('id', $tplId)->where('is_active', 1)
            ->get()->getRowArray();
        if (! $tpl) {
            return $this->bad('Template not found', 404);
        }
        if ((int) $tpl['id'] === (int) $this->site['template_id']) {
            return $this->bad('You already have this template', 422);
        }
        // Different template type (landing↔full) is a paid flow, not a switch.
        if (($tpl['template_type'] ?? '') !== ($this->site['template_type'] ?? '')) {
            return $this->bad('Use the upgrade flow to change site type', 422);
        }

        // Seed = theme preset with the customer's brand/seo carried over.
        $doc = $this->seedDoc((string) $tpl['slug']);
        if ($doc === null) {
            return $this->bad('Template has no editor preset — it may be a legacy template', 422);
        }

        $this->db->table('user_templates')->where('id', (int) $this->site['id'])->update([
            'template_id'   => (int) $tpl['id'],
            'content'       => json_encode($doc, JSON_UNESCAPED_UNICODE),
            'draft_content' => null,
        ]);
        return $this->ok(['message' => 'Template switched — customize it in the Site Builder']);
    }

    // ------------------------------------------------------------ helpers --

    /** Active templates with industry names, for the picker grid. */
    private function available(): array
    {
        return $this->db->table('templates t')
            ->select('t.id, t.slug, t.name, t.template_type, t.description, i.name AS industry_name')
            ->join('industries i', 'i.id = t.industry_id', 'left')
            ->where('t.is_active', 1)
            ->orderBy('t.industry_id')->orderBy('t.template_type')
            ->get()->getResultArray();
    }

    /**
     * Preset doc for a theme slug with brand + seo carried over from the
     * customer's current published/draft content. Null when the theme has
     * no preset (legacy template).
     */
    private function seedDoc(string $slug): ?array
    {
        $presetFile = APPPATH . "Templates/Themes/{$slug}/preset.php";
        if (! is_file($presetFile)) {
            return null;
        }
        $preset = include $presetFile;
        if (! is_array($preset) || $preset === []) {
            return null;
        }

        $cur    = json_decode($this->site['draft_content'] ?? '', true)
               ?: json_decode($this->site['content'] ?? '{}', true) ?: [];
        $keep   = array_intersect_key($cur, array_flip(['brand', 'seo']));
        $merged = $preset + $keep; // keep overrides only where preset has the key
        foreach ($keep as $k => $v) {
            $merged[$k] = is_array($preset[$k] ?? null) && is_array($v)
                ? array_merge($preset[$k], $v)
                : $v;
        }

        [$clean] = Schema::sanitize($merged);
        return $clean;
    }
}
