<?php
/**
 * Shared content normalization for template rendering.
 *
 * Bridges structural differences between:
 *  - The editor's save format (flat item_N_* keys, double-encoded JSON)
 *  - The lawyers template schema (services.items[], meta.business_name, about.bio, contact.address{})
 *  - The HVAC/autoshop schema (top-level services[], branding.business_name, about.description, contact.address_1)
 *  - The starter schema (services.items[], branding.business_name)
 *  - The ecommerce schema (featured_categories[], featured_products[])
 *
 * Called BEFORE passing $page to the template, so array_replace_recursive in
 * each template can merge properly.
 */

/**
 * Recursively decode double-encoded JSON strings and restructure flat
 * item_N_field keys into proper indexed arrays.
 */
function normalize_page_data_shared($data) {
    if (!is_array($data)) return $data;

    foreach ($data as $key => &$value) {
        // Decode double-encoded JSON strings
        if (is_string($value) && strlen($value) > 1 && ($value[0] === '[' || $value[0] === '{')) {
            $decoded = json_decode($value, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $value = normalize_page_data_shared($decoded);
                continue;
            }
        }
        if (is_array($value)) {
            $value = normalize_page_data_shared($value);
        }
    }
    unset($value);

    // Restructure flat item_N_field keys into indexed arrays
    foreach ($data as $section => $val) {
        if (!is_array($val)) continue;
        // Snapshot existing normalized items array before restructuring
        $existingItemsArr = (isset($val['items']) && is_array($val['items'])) ? $val['items'] : null;
        $items = [];
        $sectionMeta = [];
        $hasItems = false;
        foreach ($val as $k => $v) {
            if (is_string($k) && preg_match('/^item_(\d+)_(.+)$/', $k, $m)) {
                $hasItems = true;
                $idx = (int)$m[1] - 1;
                $field = $m[2];
                $fieldMap = [
                    'desc' => 'description',
                    'page_hero_text' => 'page_hero_text',
                    'page_detail' => 'page_detail',
                    'page_services' => 'page_services',
                ];
                $field = $fieldMap[$field] ?? $field;
                if (!isset($items[$idx])) $items[$idx] = [];
                $items[$idx][$field] = $v;
            } elseif (is_int($k)) {
                // Already numeric-indexed (template default format) — skip restructuring
                $hasItems = false;
                break;
            } else {
                $sectionMeta[$k] = $v;
            }
        }
        if ($hasItems && !empty($items)) {
            ksort($items);
            // Filter out items where all values are empty strings
            $items = array_filter($items, function($item) {
                foreach ($item as $v) {
                    if (is_string($v) && $v !== '') return true;
                    if (is_array($v) && !empty($v)) return true;
                }
                return false;
            });
            if (!empty($items)) {
                $data[$section] = array_values($items);
            }
            // All flat item_N_* values were empty — preserve existing normalized items if available
            elseif (!empty($existingItemsArr)) {
                $data[$section] = array_merge($sectionMeta, ['items' => $existingItemsArr]);
            }
            elseif (!empty($sectionMeta)) {
                $data[$section] = $sectionMeta;
            }
            // All items empty, no snapshot, no section meta — replace with empty array
            // so flat item_N_* keys don't pollute template defaults
            else {
                $data[$section] = [];
            }
        }
    }

    return $data;
}

/**
 * Normalize content so that it works regardless of which template renders it.
 *
 * All aliasing is additive — it only copies a value when the target key is
 * missing or empty, never overwrites existing data.
 */
function normalize_template_content($data) {
    if (!is_array($data)) return $data;

    // Step 1: Fix double-encoded JSON and flat item_N_* keys
    $data = normalize_page_data_shared($data);

    // ------------------------------------------------------------------
    // Step 2: Cross-template field aliasing (additive only)
    // ------------------------------------------------------------------

    // --- business_name: meta.business_name ↔ branding.business_name ---
    $metaBN  = $data['meta']['business_name'] ?? '';
    $brandBN = $data['branding']['business_name'] ?? '';
    if (!empty($metaBN) && empty($brandBN)) {
        $data['branding']['business_name'] = $metaBN;
    } elseif (!empty($brandBN) && empty($metaBN)) {
        $data['meta']['business_name'] = $brandBN;
    }

    // --- tagline: branding.tagline ↔ hero.tagline ---
    // hero.tagline is a decorative kicker the builder controls explicitly —
    // '' means "hide it", so only fill from branding when the key is absent.
    $brandTag = $data['branding']['tagline'] ?? '';
    if (!empty($brandTag) && !array_key_exists('tagline', $data['hero'] ?? [])) {
        $data['hero']['tagline'] = $brandTag;
    } elseif (!empty($data['hero']['tagline'] ?? '') && empty($brandTag)) {
        $data['branding']['tagline'] = $data['hero']['tagline'];
    }

    // --- meta.title: fill from page_title or business_name if empty ---
    if (empty($data['meta']['title'] ?? '')) {
        $pt = $data['meta']['page_title'] ?? '';
        if (!empty($pt)) {
            $data['meta']['title'] = $pt;
        } else {
            $bn = $data['branding']['business_name'] ?? $data['meta']['business_name'] ?? '';
            if (!empty($bn)) {
                $data['meta']['title'] = $bn . ' - Professional Services';
            }
        }
    }

    // --- about: bio ↔ description, image_url ↔ image ---
    if (isset($data['about'])) {
        $bio  = $data['about']['bio'] ?? '';
        $desc = $data['about']['description'] ?? '';
        if (!empty($bio) && empty($desc)) {
            $data['about']['description'] = $bio;
        } elseif (!empty($desc) && empty($bio)) {
            $data['about']['bio'] = $desc;
        }

        $imgUrl = $data['about']['image_url'] ?? '';
        $imgKey = $data['about']['image'] ?? '';
        if (!empty($imgUrl) && empty($imgKey)) {
            $data['about']['image'] = $imgUrl;
        } elseif (!empty($imgKey) && empty($imgUrl)) {
            $data['about']['image_url'] = $imgKey;
        }

        // about.headline: fill from about.name if missing
        if (empty($data['about']['headline'] ?? '') && !empty($data['about']['name'] ?? '')) {
            $data['about']['headline'] = 'About ' . $data['about']['name'];
        }

        // about.features: parse from 'badges' string if features missing
        if (empty($data['about']['features'] ?? []) && !empty($data['about']['badges'] ?? '')) {
            $badges = $data['about']['badges'];
            if (is_string($badges)) {
                $data['about']['features'] = array_map('trim', explode(',', $badges));
            } elseif (is_array($badges)) {
                $data['about']['features'] = $badges;
            }
        }
    }

    // --- contact: address object ↔ address_1/address_2 ---
    if (isset($data['contact'])) {
        $addrObj = $data['contact']['address'] ?? null;
        $addr1   = $data['contact']['address_1'] ?? '';
        $addr2   = $data['contact']['address_2'] ?? '';

        if (is_array($addrObj) && !empty($addrObj)) {
            // Object → string fields
            if (empty($addr1) && !empty($addrObj['line1'] ?? '')) {
                $data['contact']['address_1'] = $addrObj['line1'];
            }
            if (empty($addr2) && !empty($addrObj['line2'] ?? '')) {
                $data['contact']['address_2'] = $addrObj['line2'];
            }
            // Parse city/state/zip from line2 (e.g. "Atlanta, GA 30329")
            if (!empty($addrObj['line2'] ?? '')) {
                $line2 = trim($addrObj['line2']);
                if (preg_match('/^(.+),\s*([A-Z]{2})\s+(\d{5}(?:-\d{4})?)$/', $line2, $addrMatches)) {
                    if (empty($data['contact']['city'] ?? '')) {
                        $data['contact']['city'] = trim($addrMatches[1]);
                    }
                    if (empty($data['contact']['state'] ?? '')) {
                        $data['contact']['state'] = $addrMatches[2];
                    }
                    if (empty($data['contact']['zip'] ?? '')) {
                        $data['contact']['zip'] = $addrMatches[3];
                    }
                }
            }
        } elseif (is_string($addrObj) && $addrObj !== '') {
            // Plain string address → convert to array format
            $data['contact']['address'] = [
                'line1' => $addrObj,
                'line2' => $addr2
            ];
            if (empty($addr1)) {
                $data['contact']['address_1'] = $addrObj;
            }
        } elseif (!empty($addr1) && !is_array($addrObj)) {
            // String fields → object
            $data['contact']['address'] = [
                'line1' => $addr1,
                'line2' => $addr2
            ];
        }

        // contact.heading / subheading default
        if (empty($data['contact']['heading'] ?? '')) {
            $data['contact']['heading'] = 'Contact Us';
        }

        // social_links: top-level social_links → contact.social_links
        if (isset($data['social_links']) && is_array($data['social_links'])) {
            if (empty($data['contact']['social_links'] ?? [])) {
                $data['contact']['social_links'] = $data['social_links'];
            }
        }
        // And the reverse
        if (!empty($data['contact']['social_links'] ?? []) && empty($data['social_links'] ?? [])) {
            $data['social_links'] = $data['contact']['social_links'];
        }
    }

    // --- hero: cta_primary.text ↔ cta_text ---
    if (isset($data['hero'])) {
        $ctaPrimary = $data['hero']['cta_primary']['text'] ?? '';
        $ctaText    = $data['hero']['cta_text'] ?? '';
        if (!empty($ctaPrimary) && empty($ctaText)) {
            $data['hero']['cta_text'] = $ctaPrimary;
        } elseif (!empty($ctaText) && empty($ctaPrimary)) {
            if (!isset($data['hero']['cta_primary'])) {
                $data['hero']['cta_primary'] = [];
            }
            $data['hero']['cta_primary']['text'] = $ctaText;
        }

        // hero.email ↔ contact.email
        $heroEmail    = $data['hero']['email'] ?? '';
        $contactEmail = $data['contact']['email'] ?? '';
        if (!empty($heroEmail) && empty($contactEmail)) {
            $data['contact']['email'] = $heroEmail;
        } elseif (!empty($contactEmail) && empty($heroEmail)) {
            $data['hero']['email'] = $contactEmail;
        }

        // hero.credentials[] → why_choose_us.items[] (if why_choose_us missing)
        if (!empty($data['hero']['credentials'] ?? []) && empty($data['why_choose_us']['items'] ?? [])) {
            $items = [];
            foreach ($data['hero']['credentials'] as $cred) {
                $items[] = [
                    'icon'   => $cred['icon'] ?? 'fas fa-check',
                    'number' => '',
                    'label'  => $cred['text'] ?? ''
                ];
            }
            if (!isset($data['why_choose_us'])) {
                $data['why_choose_us'] = ['headline' => 'Why Choose Us', 'description' => '', 'items' => $items];
            } else {
                $data['why_choose_us']['items'] = $items;
            }
        }

        // Flat credential_1/2/3 → hero.credentials[]
        if (empty($data['hero']['credentials'] ?? [])) {
            $creds = [];
            for ($i = 1; $i <= 3; $i++) {
                $c = $data['hero']['credential_' . $i] ?? '';
                if (!empty($c)) {
                    $creds[] = ['icon' => 'fas fa-check', 'text' => $c];
                }
            }
            if (!empty($creds)) {
                $data['hero']['credentials'] = $creds;
            }
        }
    }

    // --- footer.message: footer.message ↔ branding.tagline ---
    if (isset($data['footer'])) {
        $footerMsg = $data['footer']['message'] ?? '';
        $brandTag = $data['branding']['tagline'] ?? '';
        if (!empty($footerMsg) && empty($brandTag)) {
            $data['branding']['tagline'] = $footerMsg;
        } elseif (!empty($brandTag) && empty($footerMsg)) {
            $data['footer']['message'] = $brandTag;
        }
    }

    // ------------------------------------------------------------------
    // Step 2b: Ecommerce ↔ standard template aliases
    // ------------------------------------------------------------------

    // featured_categories → services (for non-ecommerce templates rendering ecommerce data)
    if (!empty($data['featured_categories']) && is_array($data['featured_categories']) && empty($data['services'] ?? [])) {
        $mappedServices = [];
        foreach ($data['featured_categories'] as $cat) {
            if (!is_array($cat) || empty($cat['title'] ?? '')) continue;
            $mappedServices[] = [
                'title'       => $cat['title'],
                'description' => $cat['description'] ?? '',
                'icon'        => $cat['icon'] ?? 'fas fa-tag',
                'image'       => $cat['image'] ?? '',
                'page_content' => $cat['page_content'] ?? []
            ];
        }
        if (!empty($mappedServices)) {
            $data['services'] = [
                'section_title'       => '',
                'section_description' => '',
                'items'               => $mappedServices
            ];
            $data['_services_list'] = $mappedServices;
        }
    }

    // ------------------------------------------------------------------
    // Step 3: Normalize services structure
    // ------------------------------------------------------------------
    if (isset($data['services'])) {
        $svc = $data['services'];

        // If services has 'items' key, extract the items
        if (isset($svc['items']) && is_array($svc['items'])) {
            // Filter out items with no meaningful content
            $svcItems = array_values(array_filter($svc['items'], function($item) {
                return is_array($item) && (!empty($item['title'] ?? '') || !empty($item['description'] ?? ''));
            }));
            // Several templates read $service['icon'] unguarded — default it once here
            $svcItems = array_map(function($item) {
                if (empty($item['icon'])) { $item['icon'] = 'fas fa-check-circle'; }
                return $item;
            }, $svcItems);
            // Preserve section_title / section_description at the section level
            $sectionTitle = $svc['section_title'] ?? $svc['title'] ?? '';
            $sectionDesc  = $svc['section_description'] ?? $svc['description'] ?? '';

            // Rebuild: keep both formats available
            $data['services'] = [
                'section_title'       => $sectionTitle,
                'section_description' => $sectionDesc,
                'items'               => $svcItems
            ];
            // Also set a top-level numeric array view for templates that expect it
            $data['_services_list'] = $svcItems;
        } elseif (array_values($svc) === $svc && !empty($svc)) {
            // Already a numeric array of service objects — filter empty items
            $svc = array_values(array_filter($svc, function($item) {
                return is_array($item) && (!empty($item['title'] ?? '') || !empty($item['description'] ?? ''));
            }));
            $svc = array_map(function($item) {
                if (empty($item['icon'])) { $item['icon'] = 'fas fa-check-circle'; }
                return $item;
            }, $svc);
            $data['_services_list'] = $svc;
            // Also wrap in items format for templates that expect it
            $data['services'] = [
                'section_title'       => '',
                'section_description' => '',
                'items'               => $svc
            ];
        } else {
            // Associative but no 'items' key — might have section_title/section_description
            // but individual services as flat item_N_* keys were already restructured above
            // Check again if it became a numeric array after normalize_page_data_shared
            $vals = array_values(array_filter($svc, function($v, $k) { return is_int($k); }, ARRAY_FILTER_USE_BOTH));
            if (!empty($vals)) {
                $data['_services_list'] = $vals;
            }
        }
    }

    // ------------------------------------------------------------------
    // Step 4: Normalize testimonials structure
    // ------------------------------------------------------------------
    if (isset($data['testimonials'])) {
        $test = $data['testimonials'];
        if (isset($test['items']) && is_array($test['items'])) {
            // Filter out items with no meaningful content
            $testItems = array_values(array_filter($test['items'], function($item) {
                return is_array($item) && (!empty($item['name'] ?? '') || !empty($item['text'] ?? ''));
            }));
            $testSectionTitle = $test['section_title'] ?? '';
            $data['testimonials'] = !empty($testItems) ? $testItems : [];
            $data['_testimonials_section_title'] = $testSectionTitle;
            $data['_testimonials_with_meta'] = [
                'section_title' => $testSectionTitle,
                'items' => $testItems
            ];
        } elseif (is_array($test) && array_values($test) === $test) {
            // Already a numeric array — filter empty items
            $test = array_values(array_filter($test, function($item) {
                return is_array($item) && (!empty($item['name'] ?? '') || !empty($item['text'] ?? ''));
            }));
            if (!empty($test)) {
                $data['testimonials'] = $test;
            }
            $data['_testimonials_with_meta'] = [
                'section_title' => '',
                'items' => $test
            ];
        } else {
            // Associative array without 'items' key — likely flat item_N_* keys from user editor
            // e.g. {item_1_name: "John", item_1_text: "Great!", item_1_rating: "5", ...}
            // Parse into indexed array of objects for template compatibility.
            if (is_array($test)) {
                $parsed = [];
                for ($i = 1; $i <= 10; $i++) {
                    $name   = $test["item_{$i}_name"]   ?? '';
                    $text   = $test["item_{$i}_text"]   ?? '';
                    $rating = $test["item_{$i}_rating"] ?? '';
                    if (!empty($name) || !empty($text)) {
                        $item = ['name' => $name, 'text' => $text];
                        if ($rating !== '') $item['rating'] = (int)$rating;
                        $parsed[] = $item;
                    }
                }
                if (!empty($parsed)) {
                    $data['testimonials'] = $parsed;
                } else {
                    $data['testimonials'] = [];
                }
            } else {
                $data['testimonials'] = [];
            }
            $data['_testimonials_with_meta'] = [
                'section_title' => '',
                'items' => $data['testimonials']
            ];
        }
    }

    // ------------------------------------------------------------------
    // Step 5: Normalize stats (lawyers object format ↔ array format)
    // ------------------------------------------------------------------
    if (isset($data['stats'])) {
        $stats = $data['stats'];
        // Handle {"items": [...]} wrapper format
        if (is_array($stats) && isset($stats['items']) && is_array($stats['items'])) {
            $statsItems = array_values(array_filter($stats['items'], function($s) {
                return is_array($s) && (!empty($s['number'] ?? '') || !empty($s['label'] ?? ''));
            }));
            $data['stats'] = !empty($statsItems) ? $statsItems : [];
            $data['_stats_list'] = $statsItems;
        // Lawyers format: {years_experience: 20, cases_won: 500, success_rate: 98}
        // Autoshop format: [{number: '500+', label: 'Vehicles Transformed'}, ...]
        } elseif (is_array($stats) && !empty($stats) && !isset($stats[0])) {
            // Object format — also create array format for autoshop/hvac
            $statsArr = [];
            if (isset($stats['years_experience'])) {
                $statsArr[] = ['number' => $stats['years_experience'] . '+', 'label' => 'Years Experience', 'icon' => 'fas fa-award'];
            }
            if (isset($stats['cases_won'])) {
                $statsArr[] = ['number' => $stats['cases_won'] . '+', 'label' => 'Successful Cases', 'icon' => 'fas fa-trophy'];
            }
            if (isset($stats['success_rate'])) {
                $statsArr[] = ['number' => $stats['success_rate'] . '%', 'label' => 'Success Rate', 'icon' => 'fas fa-chart-line'];
            }
            if (!empty($statsArr)) {
                $data['_stats_list'] = $statsArr;
            }
        } elseif (is_array($stats) && isset($stats[0])) {
            $data['_stats_list'] = $stats;
        }
    }

    return $data;
}

// hairstylist / hvac-luxury call this for service slugs; defined nowhere else.
if (!function_exists('sanitize_title')) {
    function sanitize_title($title) {
        return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower((string) $title)), '-');
    }
}

/**
 * Resolve the testimonial list a template should render.
 *
 * Order of precedence:
 *  1. The buyer/prospect's own testimonials (testimonials.items, flat list,
 *     or the normalizer's _testimonials_with_meta.items).
 *  2. Builder/gallery previews ($page['_preview']) get the template's demo
 *     items with names prefixed "Example:" so the design looks complete.
 *  3. Live renders get [] — no fake reviews publish on a real business site.
 *
 * $defaultItems must be the template's numeric list of demo items.
 */
function template_testimonial_items(array $page, array $defaultItems): array {
    $section = $page['testimonials'] ?? null;
    $items = [];
    if (is_array($section)) {
        if (isset($section['items']) && is_array($section['items'])) {
            $items = $section['items'];
        } elseif (array_values($section) === $section) {
            $items = $section;
        } else {
            // Flat item_N_* or mixed assoc — keep array values only.
            $items = array_values(array_filter($section, 'is_array'));
        }
    }
    if (empty($items) && !empty($page['_testimonials_with_meta']['items'])) {
        $items = $page['_testimonials_with_meta']['items'];
    }

    $items = array_values(array_filter($items, function ($t) {
        return is_array($t) && (!empty($t['name'] ?? '') || !empty($t['text'] ?? '') || !empty($t['quote'] ?? ''));
    }));
    if (!empty($items)) {
        // Builder items only carry name/text/rating — templates render keys
        // like image/location unguarded, so backfill a stable shape.
        return array_map(function ($t) {
            return $t + [
                'name' => '', 'text' => '', 'quote' => '', 'rating' => 5,
                'image' => '', 'location' => '', 'type' => 'Client',
            ];
        }, $items);
    }

    if (!empty($page['_preview'])) {
        return array_map(function ($t) {
            if (is_array($t) && !empty($t['name'] ?? '') && strpos($t['name'], 'Example:') !== 0) {
                $t['name'] = 'Example: ' . $t['name'];
            }
            return $t;
        }, $defaultItems);
    }

    return [];
}

/**
 * 
 * Strip demo/mock text from a $defaults array so that only structural
 * scaffolding (colors, fonts, icons, array shapes) survives.
 *
 * Used when rendering DB-backed pages (live sites, draft previews) so that
 * missing DB keys result in EMPTY values rather than hard-coded demo text
 * like "Professional Business Services" or "(555) 123-4567".
 *
 * Preserves:
 *  - Color values (keys ending in _color)
 *  - Font names (font_heading, font_body)
 *  - Icon classes (fas fa-*, far fa-*, fab fa-*)
 *  - Logo/favicon paths
 *  - Boolean/numeric values
 *
 * Empties:
 *  - All other string values → ''
 *  - Numeric-indexed arrays → [] (template renders nothing)
 */
function strip_demo_defaults(array $defaults): array {
    static $keepKeys = [
        'primary_color' => 1, 'secondary_color' => 1, 'accent_color' => 1,
        'font_heading' => 1, 'font_body' => 1,
        'favicon' => 1, 'logo' => 1, 'logo_url' => 1,
    ];

    $out = [];
    foreach ($defaults as $key => $value) {
        if (is_int($key)) {
            // Numeric-indexed item (service, testimonial, stat, etc.) — drop
            continue;
        }
        if (is_array($value)) {
            if (!empty($value) && array_values($value) === $value) {
                // Pure indexed array (services list, testimonials list) → empty
                $out[$key] = [];
            } else {
                $out[$key] = strip_demo_defaults($value);
            }
        } elseif (is_string($value)) {
            if (isset($keepKeys[$key])) {
                $out[$key] = $value;
            } elseif (preg_match('/^fa[srlbd]?\s+fa-/', $value)) {
                $out[$key] = $value;
            } else {
                $out[$key] = '';
            }
        } else {
            // bool, int, float, null — keep as-is
            $out[$key] = $value;
        }
    }
    return $out;
}

/**
 * Deep merge two arrays where indexed (numeric) arrays from $source
 * completely replace those in $target instead of merging by index.
 * Associative arrays are merged recursively.
 */
function deep_merge_replace_numeric(array $target, array $source): array {
    foreach ($source as $key => $value) {
        if (is_array($value) && isset($target[$key]) && is_array($target[$key])) {
            if (empty($value) || array_keys($value) === range(0, count($value) - 1)) {
                // Indexed or empty array → replace entirely
                $target[$key] = $value;
            } else {
                // Associative array → merge recursively
                $target[$key] = deep_merge_replace_numeric($target[$key], $value);
            }
        } else {
            $target[$key] = $value;
        }
    }
    return $target;
}

/**
 * Post-merge cleanup: ensures DB values survive the merge and cleans up
 * empty sections that would otherwise render blank content.
 */
function cleanup_merged_content(array $content): array {
    // branding.business_name: meta.business_name is authoritative (direct from DB)
    // Always sync it into branding, even if branding has a non-empty default
    $dbBN = $content['meta']['business_name'] ?? '';
    if (!empty($dbBN)) {
        $content['branding']['business_name'] = $dbBN;
    }

    // meta.title: fill from page_title or business_name when empty/missing
    if (empty($content['meta']['title'] ?? '')) {
        if (!empty($content['meta']['page_title'] ?? '')) {
            $content['meta']['title'] = $content['meta']['page_title'];
        } elseif (!empty($content['branding']['business_name'] ?? '')) {
            $content['meta']['title'] = $content['branding']['business_name'];
        } elseif (!empty($content['meta']['business_name'] ?? '')) {
            $content['meta']['title'] = $content['meta']['business_name'];
        }
    }

    // about.image: prefer real URL over default local path
    if (!empty($content['about']['image_url'] ?? '') &&
        (empty($content['about']['image'] ?? '') ||
         $content['about']['image'] === 'img/about.jpg' ||
         $content['about']['image'] === 'img/about.png')) {
        $content['about']['image'] = $content['about']['image_url'];
    }

    // about.headline: when about.name exists (DB-sourced), always derive from it
    // Overwrites defaults like "About Our Professional Services"
    if (!empty($content['about']['name'] ?? '')) {
        $content['about']['headline'] = 'About ' . $content['about']['name'];
    }

    // about.description: when about.bio exists (DB-sourced), always use it
    // Overwrites defaults like "We are dedicated to providing exceptional..."
    if (!empty($content['about']['bio'] ?? '')) {
        $content['about']['description'] = $content['about']['bio'];
    }

    // about.features: when about.badges exists (DB-sourced), parse and use it
    if (!empty($content['about']['badges'] ?? '')) {
        $badges = $content['about']['badges'];
        if (is_string($badges)) {
            $content['about']['features'] = array_map('trim', explode(',', $badges));
        } elseif (is_array($badges)) {
            $content['about']['features'] = $badges;
        }
    }

    // contact: when address object exists (DB-sourced), ALWAYS use it
    // The address object is authoritative — it comes directly from the DB JSON
    $hasAddressObj = !empty($content['contact']['address']['line1'] ?? '');
    if ($hasAddressObj) {
        $content['contact']['address_1'] = $content['contact']['address']['line1'];
    }
    if (!empty($content['contact']['address']['line2'] ?? '')) {
        $line2 = trim($content['contact']['address']['line2']);
        $content['contact']['address_2'] = $line2;
        if (preg_match('/^(.+),\s*([A-Z]{2})\s+(\d{5}(?:-\d{4})?)$/', $line2, $m)) {
            // Force-overwrite: parsed values always win over defaults
            $content['contact']['city']  = trim($m[1]);
            $content['contact']['state'] = $m[2];
            $content['contact']['zip']   = $m[3];
        } elseif ($hasAddressObj) {
            // Address object present but line2 didn't parse — clear default city/state/zip
            $content['contact']['city']  = '';
            $content['contact']['state'] = '';
            $content['contact']['zip']   = '';
        }
    } elseif ($hasAddressObj) {
        // Address object with line1 only (no line2) — clear default city/state/zip
        $content['contact']['city']  = $content['contact']['city'] ?? '';
        $content['contact']['state'] = $content['contact']['state'] ?? '';
        $content['contact']['zip']   = $content['contact']['zip'] ?? '';
    }

    // Clean up empty testimonials
    if (isset($content['testimonials'])) {
        $tItems = $content['testimonials'];
        if (is_array($tItems) && isset($tItems['items'])) $tItems = $tItems['items'];
        if (is_array($tItems)) {
            $hasContent = false;
            foreach ($tItems as $t) {
                if (is_array($t) && (!empty($t['name'] ?? '') || !empty($t['text'] ?? ''))) { $hasContent = true; break; }
            }
            if (!$hasContent) $content['testimonials'] = [];
        }
    }

    // Clean up empty stats
    if (isset($content['stats'])) {
        $sItems = $content['stats'];
        if (is_array($sItems) && isset($sItems['items'])) $sItems = $sItems['items'];
        if (is_array($sItems)) {
            $hasContent = false;
            foreach ($sItems as $s) {
                if (is_array($s) && (!empty($s['number'] ?? '') || !empty($s['label'] ?? ''))) { $hasContent = true; break; }
            }
            if (!$hasContent) $content['stats'] = [];
        }
    }

    return $content;
}