<?php
/** Optional site-owned subsets of the original Bricks icon fonts. */
defined('ABSPATH') || exit;

function knk_bricks_icon_subset_rules($directory, $url, $sources, $profile, $families, $source_url = null)
{
    $rules = [];
    foreach ($families as $key => $face) {
        $item = $profile[$key] ?? null;
        if (!is_array($item)
            || !is_string($item['file'] ?? null)
            || !preg_match('~\A(?:fonts/)?[a-z0-9][a-z0-9_-]*\.woff2\z~', $item['file'])
            || empty($item['codes']) || !is_array($item['codes'])) {
            continue;
        }

        $awesome = in_array($key, ['solid', 'brands'], true);
        $range = [];
        foreach ($item['codes'] as $point) {
            if (!is_int($point) || $point < 1 || $point > 0x10FFFF || ($point >= 0xD800 && $point <= 0xDFFF)) {
                continue 2;
            }
            $range[] = sprintf('U+%X', $point);
        }

        $original = $sources . '/' . $face['source'];
        $subset = $directory . '/' . $item['file'];
        if (!is_file($original) || !is_readable($original) || !is_file($subset) || !is_readable($subset)
            || hash_file('sha256', $original) !== ($item['source_sha256'] ?? '')
            || hash_file('sha256', $subset) !== ($item['sha256'] ?? '')) {
            continue;
        }

        $family = $face['family'];
        if ($awesome) {
            // A native face with an unrestricted range can be fetched for space
            // metrics alone. Keep Bricks' own family intact for all other uses.
            if (!$source_url) {
                continue;
            }
            $family = 'KNK ' . $face['family'];
            $selector = $key === 'solid' ? '.fas,.fa-solid' : '.fab,.fa-brands';
            $rules[] = sprintf(
                '@font-face{font-family:"%s";font-style:normal;font-weight:%d;font-display:%s;src:url("%s") format("woff2");unicode-range:U+21-10FFFF}',
                $family, $face['weight'], $face['display'], esc_url($source_url . '/' . $face['source'])
            );
            $rules[] = sprintf('%s{font-family:"%s"}', $selector, $family);
        }

        // The last matching face takes priority. Keep the full face available
        // for new icons and for subsets that fail to load in the browser.
        $rules[] = sprintf(
            '@font-face{font-family:"%s";font-style:normal;font-weight:%d;font-display:%s;src:url("%s") format("woff2");unicode-range:%s}',
            $family, $face['weight'], $face['display'],
            esc_url($url . '/' . $item['file'] . '?ver=' . substr($item['sha256'], 0, 12)),
            implode(',', $range)
        );
    }
    return implode('', $rules);
}

add_action('wp_head', static function () {
    if (is_admin() || wp_doing_ajax() || !function_exists('bricks_is_builder') || bricks_is_builder()) {
        return;
    }

    $relative = '/inc/icon-subsets';
    $directory = get_stylesheet_directory() . $relative;
    if (!is_readable($directory . '/profile.json')) {
        return;
    }

    $profile = json_decode(file_get_contents($directory . '/profile.json'), true);
    $families = json_decode(file_get_contents(KNK_BRICKS_ELEMENTS_DIR . 'assets/icon-font-families.json'), true);
    if (!is_array($profile) || !is_array($families)) {
        return;
    }
    $rules = knk_bricks_icon_subset_rules($directory, get_stylesheet_directory_uri() . $relative,
        get_template_directory() . '/assets/fonts', $profile, $families, get_template_directory_uri() . '/assets/fonts');
    if ($rules !== '') {
        echo '<style id="knk-bricks-icon-subsets">' . $rules . '</style>' . "\n";
    }
}, 99);
