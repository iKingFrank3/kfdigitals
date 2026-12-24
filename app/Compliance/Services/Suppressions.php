<?php

namespace App\Compliance\Services;

/**
 * Central do-not-contact list.
 *
 * One table every outbound sender must respect, so an opted-out contact
 * can never be re-contacted by a different campaign, VA, or AI agent.
 * Values are stored normalized AND sha256-hashed: the hash is the dedupe
 * key (unique index) and keeps the list usable even if plain values are
 * scrubbed later.
 *
 * Transactional mail (magic links, receipts, renewal/cancel notices) is
 * EXEMPT — suppressions apply to marketing/promotional sends only.
 */
class Suppressions
{
    private $db;

    public function __construct(?object $db = null)
    {
        $this->db = $db ?: \Config\Database::connect();
    }

    /** Normalize a channel value (email lowercase; phone digits only). */
    public static function normalize(string $channel, string $value): string
    {
        $value = strtolower(trim($value));
        return $channel === 'phone' || $channel === 'sms'
            ? preg_replace('/\D/', '', $value)
            : $value;
    }

    /** Whether (channel, value) is suppressed. */
    public function isSuppressed(string $value, string $channel = 'email'): bool
    {
        $value = self::normalize($channel, $value);
        if ($value === '') {
            return false;
        }
        if (! $this->db->tableExists('communication_suppressions')) {
            return false;
        }
        return $this->db->table('communication_suppressions')
            ->where('channel', $channel)
            ->where('value_sha256', hash('sha256', $value))
            ->countAllResults() > 0;
    }

    /**
     * Add a suppression. Idempotent — the unique (channel, hash) key
     * makes re-adding a no-op. Returns true when a row exists afterwards.
     */
    public function add(string $value, string $channel = 'email', string $reason = 'unsubscribe', string $source = 'manual', ?int $createdBy = null): bool
    {
        $value = self::normalize($channel, $value);
        if ($value === '') {
            return false;
        }
        if (! $this->db->tableExists('communication_suppressions')) {
            return false;
        }
        $hash = hash('sha256', $value);
        $exists = $this->db->table('communication_suppressions')
            ->where('channel', $channel)->where('value_sha256', $hash)
            ->countAllResults() > 0;
        if (! $exists) {
            $this->db->table('communication_suppressions')->insert([
                'channel'          => $channel,
                'value_sha256'     => $hash,
                'value_normalized' => mb_substr($value, 0, 190),
                'reason'           => mb_substr($reason, 0, 30),
                'source'           => mb_substr($source, 0, 30),
                'created_by'       => $createdBy,
                'created_at'       => date('Y-m-d H:i:s'),
            ]);
        }
        return true;
    }

    /**
     * Filter suppressed rows out of a recipient list in bulk — one query,
     * no N+1. $rows are arrays carrying an email (or channel value) under
     * $key. Returns the KEEPERS.
     */
    public function filter(array $rows, string $key = 'email', string $channel = 'email'): array
    {
        if ($rows === []) {
            return [];
        }
        if (! $this->db->tableExists('communication_suppressions')) {
            return $rows;
        }
        $hashes = [];
        foreach ($rows as $r) {
            $v = self::normalize($channel, (string) ($r[$key] ?? ''));
            if ($v !== '') {
                $hashes[] = hash('sha256', $v);
            }
        }
        if ($hashes === []) {
            return [];
        }
        $suppressed = array_column(
            $this->db->table('communication_suppressions')
                ->select('value_sha256')
                ->where('channel', $channel)
                ->whereIn('value_sha256', array_unique($hashes))
                ->get()->getResultArray(),
            'value_sha256'
        );
        $suppressed = array_flip($suppressed);
        return array_values(array_filter($rows, static function ($r) use ($suppressed, $key, $channel) {
            $v = self::normalize($channel, (string) ($r[$key] ?? ''));
            return $v === '' || ! isset($suppressed[hash('sha256', $v)]);
        }));
    }

    /** List suppressions for the staff dashboard, newest first. */
    public function list(int $limit = 200): array
    {
        if (! $this->db->tableExists('communication_suppressions')) {
            return [];
        }
        return $this->db->table('communication_suppressions')
            ->orderBy('id', 'DESC')->get($limit)->getResultArray();
    }
}
