<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Opal template line — replaces the legacy `hairstylist` line with the
 * schema-driven engine template (Themes/opal{,-full}). Same idempotent
 * rename/insert + template_prices upsert pattern as CounselTemplate.
 * Forward-only.
 */
class OpalTemplate extends Migration
{
    public function up()
    {
        $now  = date('Y-m-d H:i:s');
        $desc = 'Soft-luxe salon & beauty — menu services, portfolio gallery, stylist roster.';

        $renames = [
            'hairstylist'      => 'opal',
            'hairstylist-full' => 'opal-full',
        ];
        foreach ($renames as $oldSlug => $newSlug) {
            if ($this->db->table('templates')->where('slug', $newSlug)->countAllResults()) {
                continue;
            }
            if ($this->db->table('templates')->where('slug', $oldSlug)->countAllResults()) {
                $this->db->table('templates')->where('slug', $oldSlug)
                    ->update(['slug' => $newSlug, 'name' => 'Opal', 'description' => $desc]);
                continue;
            }
            $this->db->table('templates')->insert([
                'slug'          => $newSlug,
                'name'          => 'Opal',
                'template_type' => str_ends_with($newSlug, '-full') ? 'full-site' : 'landing-page',
                'industry_id'   => 2, // Beauty & Wellness
                'description'   => $desc,
                'base_content'  => '{}',
                'is_active'     => 1,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
        }

        $prices = ['opal' => 19900, 'opal-full' => 49900];
        $rows = $this->db->table('templates')->select('id, slug')
            ->whereIn('slug', array_keys($prices))->get()->getResultArray();
        foreach ($rows as $t) {
            $cents = $prices[$t['slug']];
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
        // Forward-only policy.
    }
}
