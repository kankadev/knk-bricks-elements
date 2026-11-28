<?php
/** Run with wp eval-file tests/icon-subsets.php on an installation with the plugin active. */
$directory = sys_get_temp_dir() . '/knk-subset-' . bin2hex(random_bytes(8));
mkdir($directory);
try {
    file_put_contents($directory . '/original.woff', 'original');
    file_put_contents($directory . '/test.woff2', 'subset');
    $families = ['solid' => ['source' => 'original.woff', 'family' => 'Font Awesome 6 Solid', 'weight' => 900, 'display' => 'block']];
    $item = ['file' => 'test.woff2', 'codes' => [0xF00C],
        'source_sha256' => hash('sha256', 'original'), 'sha256' => hash('sha256', 'subset')];
    $render = static function ($entry) use ($directory, $families) {
        return knk_bricks_icon_subset_rules($directory, 'https://example.org/fonts', $directory, ['solid' => $entry], $families);
    };
    if (strpos($render($item), 'unicode-range:U+F00C') === false) {
        throw new RuntimeException('Valid subset missing');
    }
    foreach ([['file' => '../test.woff2'], ['file' => 'missing.woff2'], ['codes' => ['bad']], ['codes' => []],
        ['source_sha256' => 'changed'], ['sha256' => 'changed']] as $invalid) {
        if ($render(array_merge($item, $invalid)) !== '') {
            throw new RuntimeException('Invalid subset accepted');
        }
    }
    echo "Icon subset checks passed.\n";
} finally {
    unlink($directory . '/original.woff');
    unlink($directory . '/test.woff2');
    rmdir($directory);
}
