<?php
/** Run with wp eval-file tests/icon-subsets.php on an installation with the plugin active. */
$directory = sys_get_temp_dir() . '/knk-subset-' . bin2hex(random_bytes(8));
mkdir($directory);
try {
    file_put_contents($directory . '/original.woff2', 'original');
    file_put_contents($directory . '/test.woff2', 'subset');
    $families = ['solid' => ['source' => 'original.woff2', 'family' => 'Font Awesome 6 Solid', 'weight' => 900, 'display' => 'block']];
    $item = ['file' => 'test.woff2', 'codes' => [0xF00C],
        'source_sha256' => hash('sha256', 'original'), 'sha256' => hash('sha256', 'subset')];
    $render = static function ($entry) use ($directory, $families) {
        return knk_bricks_icon_subset_rules($directory, 'https://example.org/fonts', $directory, ['solid' => $entry], $families, 'https://example.org/bricks');
    };
    if (strpos($render($item), 'unicode-range:U+F00C') === false) {
        throw new RuntimeException('Valid subset missing');
    }
    $css = $render($item);
    foreach (['.fas,.fa-solid{font-family:"KNK Font Awesome 6 Solid"}',
        'https://example.org/bricks/original.woff2', 'https://example.org/fonts/test.woff2?ver='] as $expected) {
        if (strpos($css, $expected) === false) {
            throw new RuntimeException('Missing scoped local fallback');
        }
    }
    if (strpos($css, 'unicode-range:U+21-10FFFF') === false ||
        strpos($css, 'unicode-range:U+21-10FFFF') > strpos($css, 'unicode-range:U+F00C')) {
        throw new RuntimeException('Wrong face order');
    }
    foreach ([['file' => '../test.woff2'], ['file' => 'missing.woff2'], ['codes' => ['bad']], ['codes' => []], ['codes' => [0xD800]], ['codes' => [0x110000]],
        ['source_sha256' => 'changed'], ['sha256' => 'changed']] as $invalid) {
        if ($render(array_merge($item, $invalid)) !== '') {
            throw new RuntimeException('Invalid subset accepted');
        }
    }
    $families['brands'] = array_merge($families['solid'], ['family' => 'Font Awesome 6 Brands', 'weight' => 400]);
    $families['ionicons'] = array_merge($families['brands'], ['family' => 'Ionicons']);
    $mixed = knk_bricks_icon_subset_rules($directory, '/fonts', $directory, [
        'solid' => array_merge($item, ['source_sha256' => 'outdated']),
        'brands' => $item,
        'ionicons' => $item,
    ], $families, '/bricks');
    if (strpos($mixed, '.fab,.fa-brands{font-family:"KNK Font Awesome 6 Brands"}') === false
        || strpos($mixed, 'font-family:"Ionicons"') === false
        || strpos($mixed, 'Solid') !== false || substr_count($mixed, '@font-face') !== 3) {
        throw new RuntimeException('Profile isolation failed');
    }
    if (knk_bricks_icon_subset_rules($directory, '/fonts', $directory, [], $families, '/bricks') !== '') {
        throw new RuntimeException('Empty profile changed the page');
    }
    file_put_contents($directory . '/original.woff2', 'updated theme');
    if ($render($item) !== '') {
        throw new RuntimeException('Changed original accepted');
    }
    echo "Icon subset checks passed.\n";
} finally {
    unlink($directory . '/original.woff2');
    unlink($directory . '/test.woff2');
    rmdir($directory);
}
