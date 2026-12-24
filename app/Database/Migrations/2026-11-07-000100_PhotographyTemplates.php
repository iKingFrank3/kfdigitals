<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Photography category + two new engine template lines.
 *
 *  - industries   → 'photography' / 'Photography' (powers the funnel gallery
 *                   filter pill via templates.industry_id).
 *  - templates    → atelier + atelier-full (premium), lumen + lumen-full
 *                   (standard). Insert-only — no legacy rows to rename.
 *  - template_prices → atelier $299/$599, lumen $199/$499; inserted when
 *                      missing, repriced when stale.
 *
 * Idempotent, forward-only. templates.slug must equal the Themes/ dir name.
 */
class PhotographyTemplates extends Migration
{
    /** slug => [display name, description] */
    private const TEMPLATES = [
        'atelier'      => ['Atelier', 'Fine-art wedding & editorial photography — full-bleed hero, masonry portfolio, film-palette elegance.'],
        'atelier-full' => ['Atelier', 'Fine-art wedding & editorial photography — full-bleed hero, masonry portfolio, film-palette elegance.'],
        'lumen'        => ['Lumen', 'Portrait & commercial studio — split hero, session cards, photo grid, starred reviews.'],
        'lumen-full'   => ['Lumen', 'Portrait & commercial studio — split hero, session cards, photo grid, starred reviews.'],
    ];

    /** slug => cents (atelier premium 29900/59900, lumen standard 19900/49900). */
    private const PRICES = [
        'atelier'      => 29900, 'atelier-full' => 59900,
        'lumen'        => 19900, 'lumen-full'   => 49900,
    ];

    public function up()
    {
        $now = date('Y-m-d H:i:s');

        // ----------------------------------------------------- industries -
        $industry = $this->db->table('industries')->where('slug', 'photography')->get()->getRowArray();
        if (! $industry) {
            $this->db->table('industries')->insert([
                'slug'        => 'photography',
                'name'        => 'Photography',
                'icon'        => 'fas fa-camera',
                'description' => 'Photographers & photography studios',
                'is_active'   => 1,
                'sort_order'  => 10,
                'created_at'  => $now,
            ]);
            $industry = $this->db->table('industries')->where('slug', 'photography')->get()->getRowArray();
        }
        $industryId = (int) $industry['id'];

        // ------------------------------------------------------- templates -
        foreach (self::TEMPLATES as $slug => [$name, $desc]) {
            if ($this->db->table('templates')->where('slug', $slug)->countAllResults()) {
                continue; // already present
            }
            $this->db->table('templates')->insert([
                'slug'          => $slug,
                'name'          => $name,
                'template_type' => str_ends_with($slug, '-full') ? 'full-site' : 'landing-page',
                'industry_id'   => $industryId,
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
            $cents  = self::PRICES[$t['slug']];
            $price  = $this->db->table('template_prices')->where('template_id', $t['id'])->get()->getRowArray();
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
        // Forward-only policy: no drops, no auto-reversal of inserts.
    }
}
