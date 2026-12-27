<?php

namespace App\Controllers\Staff;

use App\Controllers\MarketSiteController;
use App\Services\Growth\HostRegistry;
use App\Services\Growth\MarketAssetPublisher;

/**
 * /staff/growth/assets — the market asset portfolio: creation from approved
 * markets, draft editing with CAS protection, publish/pause/retire/rollback
 * workflow, host-label assignment and collision-safe claims.
 *
 * Capability split per contract:
 *   assets.view     read portfolio + detail
 *   assets.edit     create assets, edit drafts, assign hosts
 *   assets.publish  publish, pause, retire, rollback, release hosts
 *   assets.lease    (Phase 7 — lease management)
 *
 * Publish is doubly gated: this controller requires the staff capability
 * AND MarketAssetPublisher refuses unless the market itself is approved.
 */
class GrowthAssetsController extends StaffBase
{
    private function publisher(): MarketAssetPublisher
    {
        return new MarketAssetPublisher($this->db);
    }

    // --------------------------------------------------------- portfolio --

    public function index()
    {
        $filters = array_filter([
            'status' => trim((string) $this->request->getGet('status')),
        ], static fn ($v) => $v !== '');

        $assets    = $this->publisher()->portfolio($filters);
        $audit     = (new HostRegistry($this->db))->collisionAudit();
        $approved  = $this->db->table('markets m')
            ->select('m.id, m.service_name, m.geo_name')
            ->join('market_assets ma', 'ma.market_id = m.id', 'left')
            ->where('m.status', 'approved')
            ->where('ma.id IS NULL', null, false)
            ->orderBy('m.geo_name', 'ASC')
            ->get()->getResultArray();

        // Templates selectable for assets: the internal market-neutral row
        // plus any template whose slug has an engine manifest (assets render
        // exclusively through the engine — never legacy PHP templates).
        $templates = array_values(array_filter(
            $this->db->table('templates')->select('id, name, slug')->orderBy('name', 'ASC')->get()->getResultArray(),
            static fn (array $t): bool => \App\Templates\Manifest::exists((string) $t['slug'])
        ));

        return $this->staffView('growth/assets', [
            'assets'    => $assets,
            'filters'   => $filters,
            'approved'  => $approved,
            'templates' => $templates,
            'audit'     => $audit,
            'msg'       => (string) $this->request->getGet('msg'),
        ], 'growth-assets', 'Market assets | KF Digitals');
    }

    // ----------------------------------------------------------- detail --

    public function show(int $id)
    {
        $asset = $this->publisher()->find($id);
        if (! $asset) {
            return redirect()->to('/staff/growth/assets?msg=' . urlencode('Asset not found'));
        }

        $market = $this->db->table('markets')->where('id', (int) $asset['market_id'])->get()->getRowArray();
        $claim  = $this->db->table('host_claims')->where('market_asset_id', $id)->get()->getRowArray();
        $tpl    = $this->db->table('templates')->select('id, name, slug')->where('id', (int) $asset['template_id'])->get()->getRowArray();

        $versions = $this->publisher()->versions($id);
        $events   = $this->db->table('asset_lifecycle_events')
            ->where('asset_type', 'market_asset')->where('asset_id', $id)
            ->orderBy('occurred_at', 'DESC')->limit(30)->get()->getResultArray();

        $root = env('infra.rootDomain') ?: 'kfdigitals.com';
        $previewUrl = $claim
            ? 'https://' . $claim['host_label'] . '.' . $root . '/_preview/' . MarketSiteController::previewToken($asset)
            : null;

        return $this->staffView('growth/asset', [
            'asset'      => $asset,
            'market'     => $market,
            'claim'      => $claim,
            'template'   => $tpl,
            'versions'   => $versions,
            'events'     => $events,
            'draft'      => json_decode((string) $asset['neutral_draft'], true) ?: [],
            'previewUrl' => $previewUrl,
            'rootDomain' => $root,
            'msg'        => (string) $this->request->getGet('msg'),
        ], 'growth-assets', 'Asset #' . $id . ' | KF Digitals');
    }

    // ---------------------------------------------------------- creation --

    public function create()
    {
        $marketId   = (int) $this->request->getPost('market_id');
        $templateId = (int) $this->request->getPost('template_id');
        $name       = trim((string) $this->request->getPost('name'));

        $result = $this->publisher()->createForMarket($marketId, $templateId, (int) $this->staff['id'], $name);
        if (! $result['asset']) {
            $messages = [
                'market_not_found'    => 'Market not found',
                'market_not_approved' => 'Only APPROVED markets can launch an asset',
                'template_not_found'  => 'Template not found',
                'create_failed'       => 'Asset creation failed — see logs',
            ];
            return redirect()->to('/staff/growth/assets?msg=' . urlencode($messages[$result['error']] ?? 'Creation failed'));
        }

        $verb = $result['created'] ? 'Asset created' : 'Asset already exists for this market';
        return redirect()->to('/staff/growth/assets/' . $result['asset']['id'] . '?msg=' . urlencode($verb));
    }

    // --------------------------------------------------------- draft edit --

    /**
     * Draft save: accepts the structured JSON payload the editor emits.
     * The hidden lock_version field is the CAS token — a stale tab loses
     * instead of silently reverting someone else's edit.
     */
    public function saveDraft(int $id)
    {
        $asset = $this->publisher()->find($id);
        if (! $asset) {
            return redirect()->to('/staff/growth/assets?msg=' . urlencode('Asset not found'));
        }

        $draftJson = (string) $this->request->getPost('draft_json');
        $draft     = json_decode($draftJson, true);
        if (! is_array($draft) || $draft === []) {
            return redirect()->to('/staff/growth/assets/' . $id . '?msg=' . urlencode('Invalid draft JSON — nothing saved'));
        }

        $expected = (int) $this->request->getPost('lock_version');
        $result   = $this->publisher()->saveDraft($id, $draft, $expected);

        if (! $result['ok']) {
            $msg = $result['error'] === 'stale_lock_version'
                ? 'Someone else saved first — reload before editing (your changes were NOT applied)'
                : 'Draft save failed: ' . $result['error'];
            return redirect()->to('/staff/growth/assets/' . $id . '?msg=' . urlencode($msg));
        }

        return redirect()->to('/staff/growth/assets/' . $id . '?msg=' . urlencode('Draft saved'));
    }

    // ---------------------------------------------------- publish workflow --

    public function publish(int $id)
    {
        $asset = $this->publisher()->find($id);
        if (! $asset) {
            return redirect()->to('/staff/growth/assets?msg=' . urlencode('Asset not found'));
        }

        $expected = (int) $this->request->getPost('lock_version');
        $result   = $asset['status'] === 'published'
            ? $this->publisher()->republish($id, (int) $this->staff['id'], $expected)
            : $this->publisher()->publish($id, (int) $this->staff['id'], $expected);

        $messages = [
            'market_not_approved'  => 'Publish refused — the market is not approved',
            'stale_lock_version'   => 'Stale edit session — reload and try again',
            'empty_draft'          => 'Nothing to publish — the draft is empty',
            'invalid_state_retired'=> 'Retired assets cannot be published',
            'publish_failed'       => 'Publish failed — see logs',
        ];
        $msg = $result['ok']
            ? ($asset['status'] === 'published' ? 'Republished live content' : 'Asset published')
            : ($messages[$result['error']] ?? 'Publish refused: ' . $result['error']);

        return redirect()->to('/staff/growth/assets/' . $id . '?msg=' . urlencode($msg));
    }

    public function pause(int $id)
    {
        $ok  = $this->publisher()->pause($id, (int) $this->staff['id']);
        $msg = $ok ? 'Asset paused — host now serves the neutral fallback' : 'Only published assets can be paused';
        return redirect()->to('/staff/growth/assets/' . $id . '?msg=' . urlencode($msg));
    }

    public function retire(int $id)
    {
        $ok  = $this->publisher()->retire($id, (int) $this->staff['id']);
        $msg = $ok ? 'Asset retired' : 'Retire failed';
        return redirect()->to('/staff/growth/assets/' . $id . '?msg=' . urlencode($msg));
    }

    public function rollback(int $id)
    {
        $versionId = (int) $this->request->getPost('version_id');
        $result    = $this->publisher()->rollback($id, $versionId, (int) $this->staff['id']);
        $msg       = $result['ok'] ? 'Rolled back — new revision created from the selected version' : 'Rollback failed: ' . ($result['error'] ?? 'unknown');
        return redirect()->to('/staff/growth/assets/' . $id . '?msg=' . urlencode($msg));
    }

    // ----------------------------------------------------------- hosts --

    /**
     * Assign a host label: normalize + atomic claim through the registry.
     * One label per asset (UNIQUE market_asset_id); re-assigning first
     * releases the old claim.
     */
    public function assignHost(int $id)
    {
        $asset = $this->publisher()->find($id);
        if (! $asset) {
            return redirect()->to('/staff/growth/assets?msg=' . urlencode('Asset not found'));
        }
        if ($asset['status'] === 'retired') {
            return redirect()->to('/staff/growth/assets/' . $id . '?msg=' . urlencode('Retired assets cannot claim hosts'));
        }

        $label    = (string) $this->request->getPost('host_label');
        $registry = new HostRegistry($this->db);

        if (HostRegistry::normalize($label) === null) {
            return redirect()->to('/staff/growth/assets/' . $id . '?msg=' . urlencode('Invalid host label — lowercase letters, digits, hyphens only'));
        }

        $existing = $this->db->table('host_claims')->where('market_asset_id', $id)->get()->getRowArray();

        $this->db->transStart();
        try {
            if ($existing) {
                $this->db->table('host_claims')->where('host_label', $existing['host_label'])->delete();
            }
            $claim = $registry->claimForAsset($label, $id);
            if (! $claim) {
                $this->db->transRollback();
                return redirect()->to('/staff/growth/assets/' . $id . '?msg=' . urlencode('Host label unavailable — already claimed or reserved'));
            }
            // Canonical origin always derives from the CURRENT claim.
            $this->publisher()->syncCanonicalOrigin($id);
            $this->db->transComplete();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return redirect()->to('/staff/growth/assets/' . $id . '?msg=' . urlencode('Host assignment failed'));
        }

        return redirect()->to('/staff/growth/assets/' . $id . '?msg=' . urlencode('Host assigned: ' . $claim['host_label']));
    }

    public function releaseHost(int $id)
    {
        $claim = $this->db->table('host_claims')->where('market_asset_id', $id)->get()->getRowArray();
        if (! $claim) {
            return redirect()->to('/staff/growth/assets/' . $id . '?msg=' . urlencode('No host assigned'));
        }
        $ok  = (new HostRegistry($this->db))->releaseAssetClaim($claim['host_label']);
        $msg = $ok ? 'Host released' : 'Release refused — pause or retire the published asset first';
        return redirect()->to('/staff/growth/assets/' . $id . '?msg=' . urlencode($msg));
    }
}
