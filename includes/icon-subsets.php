<?php
/** Optional site-owned subsets of the original Bricks icon fonts. */
defined('ABSPATH') || exit;

function knk_bricks_icon_subset_rules($directory, $url, $sources, $profile, $families)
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

        $range = [];
        foreach ($item['codes'] as $point) {
            if (!is_int($point) || $point < 1 || $point > 0x10FFFF) {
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

        $rules[] = sprintf(
            '@font-face{font-family:"%s";font-style:normal;font-weight:%d;font-display:%s;src:url("%s") format("woff2");unicode-range:%s}',
            $face['family'], $face['weight'], $face['display'],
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
        get_template_directory() . '/assets/fonts', $profile, $families);
    if ($rules !== '') {
        echo '<style id="knk-bricks-icon-subsets">' . $rules . '</style>' . "\n";
    }
}, 99);
