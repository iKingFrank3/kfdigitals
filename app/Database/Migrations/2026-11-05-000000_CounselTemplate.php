<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Counsel template line — replaces the legacy `lawyers` line with the
 * schema-driven engine template (Themes/counsel{,-full}).
 *
 *  - templates      → lawyers / lawyers-full renamed to counsel /
 *                     counsel-full (same pattern as TemplateEnginePricing's
 *                     pilot renames). Rows are INSERTed when absent so fresh
 *                     databases get the line too.
 *  - template_prices → standard tier: $199 landing / $499 full; inserted when
 *                     missing, repriced when stale.
 *
 * Idempotent, forward-only.
 */
class CounselTemplate extends Migration
{
    public function up()
    {
        $now = date('Y-m-d H:i:s');
        $desc = 'Editorial law-firm site — serif type, practice areas, attorneys and FAQ. Built on the template engine.';

        // --------------------------------------------------- pilot rename --
        $renames = [
            'lawyers'      => ['counsel',      'landing-page'],
            'lawyers-full' => ['counsel-full', 'full-site'],
        ];
        foreach ($renames as $oldSlug => [$newSlug, $type]) {
            if ($this->db->table('templates')->where('slug', $newSlug)->countAllResults()) {
                continue; // already renamed
            }
            if ($this->db->table('templates')->where('slug', $oldSlug)->countAllResults()) {
                $this->db->table('templates')->where('slug', $oldSlug)
                    ->update(['slug' => $newSlug, 'name' => 'Counsel', 'description' => $desc]);
                continue;
            }
            // Fresh DB: no row to rename — insert one (industry 1 = Legal Services).
            $this->db->table('templates')->insert([
                'slug'          => $newSlug,
                'name'          => 'Counsel',
                'template_type' => $type,
                'industry_id'   => 1,
                'description'   => $desc,
                'base_content'  => '{}',
                'is_active'     => 1,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
        }

        // ------------------------------------------------- template_prices -
        $prices = ['counsel' => 19900, 'counsel-full' => 49900];
        $rows = $this->db->table('templates')->select('id, slug')
            ->whereIn('slug', array_keys($prices))->get()->getResultArray();
        foreach ($rows as $t) {
            $cents = $prices[$t['slug']];
            $price = $this->db->table('template_prices')->where('template_id', $t['id'])->get()->getRowArray();
            if ($price) {
                if ((int) $price['price_cents'] !== $cents) {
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
