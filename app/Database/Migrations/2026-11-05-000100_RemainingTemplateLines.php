<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Remaining template lines — completes the legacy→engine migration for all
 * four industries not covered by the pilot renames (TemplateEnginePricing)
 * or CounselTemplate.
 *
 *  - templates  → autoshop→torque, starter→mainstreet, ecommerce→mercantile,
 *                 lawyers-prestige→lexington (landing + full each). Renames in
 *                 place when the legacy row exists, inserts when it doesn't —
 *                 so staging and fresh DBs converge.
 *  - template_prices → standard lines $199/$499, lexington (premium) $299/$599;
 *                      inserted when missing, repriced when stale.
 *
 * Idempotent, forward-only. After this, every templates.slug has a matching
 * Themes/ dir — the legacy app/Legacy/sales/templates renderer is fully
 * replaced.
 */
class RemainingTemplateLines extends Migration
{
    /** old slug => [new slug, display name, description] */
    private const RENAMES = [
        'autoshop'               => ['torque',          'Torque Auto', 'Rugged, no-nonsense auto repair — urgent CTAs, upfront-pricing copy.'],
        'autoshop-full'          => ['torque-full',     'Torque Auto', 'Rugged, no-nonsense auto repair — urgent CTAs, upfront-pricing copy.'],
        'starter'                => ['mainstreet',      'Mainstreet',  'Warm local-business site — photo gallery and service cards.'],
        'starter-full'           => ['mainstreet-full', 'Mainstreet',  'Warm local-business site — photo gallery and service cards.'],
        'ecommerce'              => ['mercantile',      'Mercantile',  'Clean modern retail — curated product grid front and center.'],
        'ecommerce-full'         => ['mercantile-full', 'Mercantile',  'Clean modern retail — curated product grid front and center.'],
        'lawyers-prestige'       => ['lexington',       'Lexington',   'Prestige law firm — midnight/gold palettes, partner roster, Journal.'],
        'lawyers-prestige-full'  => ['lexington-full',  'Lexington',   'Prestige law firm — midnight/gold palettes, partner roster, Journal.'],
    ];

    /** new slug => cents (standard 19900/49900, premium 29900/59900). */
    private const PRICES = [
        'torque'          => 19900, 'torque-full'     => 49900,
        'mainstreet'      => 19900, 'mainstreet-full' => 49900,
        'mercantile'      => 19900, 'mercantile-full' => 49900,
        'lexington'       => 29900, 'lexington-full'  => 59900,
    ];

    /** new slug => industries.id for fresh-row inserts. */
    private const INDUSTRY_IDS = [
        'torque'          => 7, 'torque-full'     => 7,
        'mainstreet'      => 8, 'mainstreet-full' => 8,
        'mercantile'      => 9, 'mercantile-full' => 9,
        'lexington'       => 1, 'lexington-full'  => 1,
    ];

    public function up()
    {
        $now = date('Y-m-d H:i:s');

        foreach (self::RENAMES as $oldSlug => [$newSlug, $name, $desc]) {
            if ($this->db->table('templates')->where('slug', $newSlug)->countAllResults()) {
                continue; // already renamed
            }
            if ($this->db->table('templates')->where('slug', $oldSlug)->countAllResults()) {
                $this->db->table('templates')->where('slug', $oldSlug)
                    ->update(['slug' => $newSlug, 'name' => $name, 'description' => $desc]);
                continue;
            }
            // Fresh DB: no row to rename — insert one.
            $this->db->table('templates')->insert([
                'slug'          => $newSlug,
                'name'          => $name,
                'template_type' => str_ends_with($newSlug, '-full') ? 'full-site' : 'landing-page',
                'industry_id'   => self::INDUSTRY_IDS[$newSlug],
                'description'   => $desc,
                'base_content'  => '{}',
                'is_active'     => 1,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
        }

        // ------------------------------------------------- template_prices -
        $rows = $this->db->table('templates')->select('id, slug')
            ->whereIn('slug', array_keys(self::PRICES))->get()->getResultArray();
        foreach ($rows as $t) {
            $cents = self::PRICES[$t['slug']];
            $price = $this->db->table('template_prices')->where('template_id', $t['id'])->get()->getRowArray();
            if ($price) {
                if ((int) $price['price_cents'] !== $cents || ! (int) $price['is_active']) {
                    $this->db->table('template_prices')->where('template_id', $t['id'])
                        ->update(['price_cents' => $cents, 'is_active' => 1, 'updated_at' => $now]);
                }
            } else {
                $this->db->table('template_prices')->insert([
                    'template_id' => $t['id'],
                    'price_cents' => $cents,
                    'is_active'   => 1,
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ]);
            }
        }
    }

    public function down()
    {
        // Forward-only policy: no drops, no auto-reversal of renames.
    }
}
