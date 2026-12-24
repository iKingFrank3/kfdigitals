<?php

namespace App\Services;

/**
 * Shared schema-driven field renderer — the single source for turning a
 * Schema field definition into a builder input bound to a content
 * dot-path. Used by the funnel guided builder AND the customer-portal
 * site editor so field markup never diverges.
 *
 * Produces the cb-* markup the builder chrome styles; `data-path`
 * attributes carry content v2 dot-paths (items repeaters index by
 * position and get re-indexed client-side on add/remove).
 */
class FieldRenderer
{
    /**
     * Render one field input bound to a content dot-path.
     *
     * @param string $path  dot-path like 'services.items.0.title'
     * @param array  $def   schema field def (type,label,help,max,fields,options)
     * @param mixed  $value current value
     */
    public static function render(string $path, array $def, mixed $value = ''): string
    {
        $type    = $def['type'] ?? 'text';
        $label   = $def['label'] ?? $path;
        $max     = (int) ($def['max'] ?? 0);
        $help    = $def['help'] ?? '';
        $id      = 'f_' . preg_replace('/[^a-z0-9]/', '_', $path);
        $maxAttr = $max ? ' maxlength="' . $max . '"' : '';
        $out     = '<div class="cb-field" data-ftype="' . esc($type) . '">';
        $count   = '';
        // Length counter for ideal-ranged fields (SEO title/description).
        // Builder JS updates it live — server emits the initial state.
        if (isset($def['ideal']) && in_array($type, ['text', 'textarea'], true)) {
            [$lo, $hi] = $def['ideal'];
            $len = mb_strlen((string) $value);
            $ok  = $len >= $lo && $len <= $hi ? ' cb-count--ok' : '';
            $count = '<span class="cb-count' . $ok . '" data-lo="' . (int) $lo . '" data-hi="' . (int) $hi . '">' . $len . '</span>';
        }
        $out    .= '<label class="cb-label" for="' . esc($id) . '">' . esc($label) . $count . '</label>';

        switch ($type) {
            case 'textarea':
                $out .= '<textarea id="' . esc($id) . '" class="cb-input" rows="3" data-path="' . esc($path) . '"' . $maxAttr . '>' . esc((string) $value) . '</textarea>';
                break;

            case 'image':
                $out .= '<div class="cb-img"><input type="hidden" data-path="' . esc($path) . '" value="' . esc((string) $value) . '">'
                    . '<div class="cb-thumb"' . ($value ? ' style="background-image:url(' . esc((string) $value, 'attr') . ')"' : '') . '></div>'
                    . '<button type="button" class="cb-btn cb-btn--ghost cb-upload" data-target="' . esc($id) . '">Upload image</button>'
                    . '<input type="file" id="' . esc($id) . '" accept="image/*" hidden></div>'
                    . '<div class="cb-uprights">' . esc(\App\Compliance\Services\Clickwrap::uploadRights()) . '</div>';
                break;

            case 'link':
                $sub = $def['fields'] ?? [];
                $out .= '<div class="cb-link">';
                foreach ($sub as $k => $sd) {
                    $v = is_array($value) ? ($value[$k] ?? '') : '';
                    $out .= '<input class="cb-input" data-path="' . esc($path . '.' . $k) . '" placeholder="' . esc($sd['label'] ?? $k) . '" value="' . esc((string) $v) . '"' . $maxAttr . '>';
                }
                $out .= '</div>';
                break;

            case 'items':
                $items = is_array($value) ? array_values($value) : [];
                if ($items === []) {
                    $items = [[]]; // first (empty) row — also the +Add clone source
                }
                $out .= '<div class="cb-items" data-items="' . esc($path) . '" data-max="' . $max . '">';
                // Inert blank row — the builder's +Add clones this when
                // every live row has been removed (cloning the last row
                // leaves old values behind; a missing clone throws).
                $out .= '<template class="cb-tpl"><div class="cb-item" data-i="0">';
                foreach (($def['fields'] ?? []) as $k => $sd) {
                    $out .= self::render($path . '.0.' . $k, $sd, '');
                }
                $out .= '<button type="button" class="cb-rm" data-rm>Remove</button></div></template>';
                foreach ($items as $i => $item) {
                    $out .= '<div class="cb-item" data-i="' . $i . '">';
                    foreach (($def['fields'] ?? []) as $k => $sd) {
                        $out .= self::render($path . '.' . $i . '.' . $k, $sd, is_array($item) ? ($item[$k] ?? '') : '');
                    }
                    $out .= '<button type="button" class="cb-rm" data-rm>Remove</button></div>';
                }
                $out .= '<button type="button" class="cb-btn cb-btn--ghost cb-add">+ Add ' . esc(rtrim($label, 's')) . '</button></div>';
                break;

            case 'select':
                $options = (array) ($def['options'] ?? []);
                $out    .= '<select id="' . esc($id) . '" class="cb-input" data-path="' . esc($path) . '">';
                // Options may carry their own empty-choice label ('' key);
                // the automatic "Auto" placeholder would duplicate it.
                if (! array_key_exists('', $options)) {
                    $out .= '<option value="">' . esc($def['empty_label'] ?? 'Auto') . '</option>';
                }
                foreach ($options as $k => $glyph) {
                    // Two option styles: icon glyph + key (🔧 wrench) for the
                    // icon picker, or a full sentence label used as-is.
                    $g     = (string) $glyph;
                    $name  = mb_strlen($g) <= 4 && $g !== '' ? $g . ' ' . $k : $g;
                    $sel   = ((string) $value) === (string) $k ? ' selected' : '';
                    $out  .= '<option value="' . esc((string) $k, 'attr') . '"' . $sel . '>' . esc($name) . '</option>';
                }
                $out .= '</select>';
                break;

            case 'palette':
                return ''; // rendered by the look panel, not generically

            case 'pagemap':
                return ''; // per-page SEO map — rendered by the SEO panel UI

            case 'hidden':
                return '';

            default:
                $it   = in_array($type, ['email', 'tel', 'url'], true) ? $type : 'text';
                $out .= '<input type="' . $it . '" id="' . esc($id) . '" class="cb-input" data-path="' . esc($path) . '" value="' . esc((string) $value) . '"' . $maxAttr . '>';
        }

        if ($help !== '') {
            $out .= '<p class="cb-help">' . esc($help) . '</p>';
        }
        return $out . '</div>';
    }
}
