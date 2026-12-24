<?php

namespace App\Compliance\Services;

use App\Compliance\Config\Compliance;

/**
 * Versioned legal documents — publish, current, version lookup.
 *
 * Invariants:
 *   - legal_document_versions rows are immutable once inserted; a "new
 *     version" is a new row, never an update.
 *   - The CURRENT version of a document is the highest published_at row.
 *   - Acceptance evidence references version ids (which pin sha256), so
 *     what a user agreed to is provable forever.
 *
 * Extractable to kfdigitals/saas-compliance: no funnel-specific code.
 */
class LegalDocuments
{
    private $db;
    private Compliance $config;

    public function __construct(?object $db = null)
    {
        $this->db     = $db ?: \Config\Database::connect();
        $this->config = new Compliance();
    }

    /** All enabled documents with their current version row (or null). */
    public function all(): array
    {
        $out = [];
        foreach (array_keys($this->config->documents) as $slug) {
            $doc = $this->document($slug);
            if ($doc) {
                $doc['current'] = $this->currentVersion($slug);
                $out[$slug] = $doc;
            }
        }
        return $out;
    }

    /** The document row for a slug, or null. */
    public function document(string $slug): ?array
    {
        $row = $this->db->table('legal_documents')
            ->where('slug', $slug)->where('is_active', 1)->get()->getRowArray();
        return $row ?: null;
    }

    /**
     * The current (latest published) version of a document:
     *   [id, version, body_html, sha256, is_material, published_at]
     */
    public function currentVersion(string $slug): ?array
    {
        $doc = $this->document($slug);
        if (! $doc) {
            return null;
        }
        $row = $this->db->table('legal_document_versions')
            ->where('document_id', (int) $doc['id'])
            ->orderBy('published_at', 'DESC')->orderBy('id', 'DESC')
            ->limit(1)->get()->getRowArray();
        return $row ?: null;
    }

    /** A specific version row by document slug + version string. */
    public function version(string $slug, string $version): ?array
    {
        $doc = $this->document($slug);
        if (! $doc) {
            return null;
        }
        $row = $this->db->table('legal_document_versions')
            ->where('document_id', (int) $doc['id'])
            ->where('version', $version)
            ->get()->getRowArray();
        return $row ?: null;
    }

    /** All versions of a document, newest first (for history display). */
    public function versions(string $slug): array
    {
        $doc = $this->document($slug);
        if (! $doc) {
            return [];
        }
        return $this->db->table('legal_document_versions')
            ->select('id, version, sha256, is_material, published_at, published_by')
            ->where('document_id', (int) $doc['id'])
            ->orderBy('published_at', 'DESC')->orderBy('id', 'DESC')
            ->get()->getResultArray();
    }

    /**
     * Publish a new immutable version of a document.
     *
     *   publish('terms', '1.1', $html, material: true, publishedBy: 3)
     *
     * Returns the new version id. Throws on duplicate version string or
     * empty body. Never updates existing rows — versioning is append-only.
     */
    public function publish(string $slug, string $version, string $bodyHtml, bool $material = false, ?int $publishedBy = null): int
    {
        $doc = $this->document($slug);
        if (! $doc) {
            throw new \InvalidArgumentException('Unknown document: ' . $slug);
        }
        $version = trim($version);
        if ($version === '' || mb_strlen($version) > 30) {
            throw new \InvalidArgumentException('Version string required (max 30 chars)');
        }
        if (trim($bodyHtml) === '') {
            throw new \InvalidArgumentException('Body cannot be empty');
        }
        if ($this->version($slug, $version) !== null) {
            throw new \InvalidArgumentException("Version {$version} already exists for {$slug} — versions are immutable");
        }

        $this->db->table('legal_document_versions')->insert([
            'document_id'  => (int) $doc['id'],
            'version'      => $version,
            'body_html'    => $bodyHtml,
            'sha256'       => hash('sha256', $bodyHtml),
            'is_material'  => $material ? 1 : 0,
            'published_at' => date('Y-m-d H:i:s'),
            'published_by' => $publishedBy,
        ]);
        return (int) $this->db->insertID();
    }

    /**
     * Slugs that require acceptance for this subject at this touchpoint.
     *
     * Material-aware: a document is "pending" when the user has never
     * accepted the latest MATERIAL version or any newer one. Non-material
     * publishes (typo fixes, formatting) never force re-acceptance —
     * that is the entire point of the is_material flag. Version ids are
     * monotonic per document, so "accepted version id >= latest material
     * version id" is the test.
     */
    public function pendingAcceptances(string $touchpoint, ?int $userId, ?string $email): array
    {
        $required = $this->config->requiredAcceptances[$touchpoint] ?? [];
        if ($required === [] || (! $userId && ! $email)) {
            return [];
        }
        $pending = [];
        foreach ($required as $slug) {
            $doc = $this->document($slug);
            if (! $doc) {
                continue;
            }
            $material = $this->db->table('legal_document_versions')
                ->where('document_id', (int) $doc['id'])->where('is_material', 1)
                ->orderBy('id', 'DESC')->limit(1)->get()->getRowArray();
            if (! $material) {
                continue; // nothing enforceable published yet
            }
            if (! $this->hasAcceptedSince((int) $doc['id'], (int) $material['id'], $userId, $email)) {
                $pending[] = $slug;
            }
        }
        return $pending;
    }

    /** Accepted any version of $documentId with id >= $minVersionId? */
    public function hasAcceptedSince(int $documentId, int $minVersionId, ?int $userId, ?string $email): bool
    {
        if (! $userId && ! $email) {
            return false;
        }
        $versionIds = array_column(
            $this->db->table('legal_document_versions')
                ->select('id')->where('document_id', $documentId)
                ->where('id >=', $minVersionId)->get()->getResultArray(),
            'id'
        );
        if ($versionIds === []) {
            return false;
        }
        $q = $this->db->table('user_legal_acceptances')->whereIn('version_id', $versionIds);
        $q->groupStart();
        if ($userId) {
            $q->where('user_id', $userId);
        }
        if ($email) {
            $q->{ $userId ? 'orWhere' : 'where' }('lead_email', strtolower(trim($email)));
        }
        $q->groupEnd();
        return $q->countAllResults() > 0;
    }

    /** Whether a version id was ever accepted by this user or email. */
    public function hasAccepted(int $versionId, ?int $userId, ?string $email): bool
    {
        $q = $this->db->table('user_legal_acceptances')->where('version_id', $versionId);
        $q->groupStart();
        if ($userId) {
            $q->where('user_id', $userId);
        }
        if ($email) {
            if ($userId) {
                $q->orWhere('lead_email', strtolower(trim($email)));
            } else {
                $q->where('lead_email', strtolower(trim($email)));
            }
        }
        $q->groupEnd();
        if (! $userId && ! $email) {
            return false;
        }
        return $q->countAllResults() > 0;
    }

    /**
     * Version ids currently in force for the documents a touchpoint
     * requires — used to write acceptance rows at capture time.
     *   [slug => ['id', 'version', 'sha256']]
     */
    public function requiredCurrentVersions(string $touchpoint): array
    {
        $out = [];
        foreach ($this->config->requiredAcceptances[$touchpoint] ?? [] as $slug) {
            $cur = $this->currentVersion($slug);
            if ($cur) {
                $out[$slug] = [
                    'id'      => (int) $cur['id'],
                    'version' => (string) $cur['version'],
                    'sha256'  => (string) $cur['sha256'],
                ];
            }
        }
        return $out;
    }

    /** Footer link list — every enabled document with a published version. */
    public function footerLinks(): array
    {
        $links = [];
        foreach ($this->config->documents as $slug => $meta) {
            if ($this->currentVersion($slug) === null) {
                continue;
            }
            $links[] = [
                'slug'  => $slug,
                'title' => $meta['title'],
                'path'  => $meta['path'],
            ];
        }
        return $links;
    }
}
