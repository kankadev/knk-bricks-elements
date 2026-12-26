<?php
// Run with wp eval-file in WordPress with Bricks and KNK Bricks Elements active.
if (!defined('WP_CLI') || !WP_CLI) {
    exit;
}

$fields = [
    'knk_email' => 'post@example.org',
    'knk_address' => "Haus A & B\nBerlin",
    'knk_phonenumber_view' => '030 123',
    'knk_phonenumber_value' => '+4930123',
    'knk_mobilenumber_view' => '0152 123',
    'knk_mobilenumber_value' => '+49152123',
];
$fixture = static function () use (&$fields) { return $fields; };
add_filter('pre_option_knk-kontaktinformationen', $fixture);
try {
    $render = static function ($key, $link = true) {
        $el = new KNK_Contact_Info_Element();
        $el->settings = ['info_type' => $key, 'linking' => $link, 'icons' => true];
        ob_start();
        $el->render();
        return ob_get_clean();
    };
    foreach ([
        'knk_email' => 'mailto:post@example.org',
        'knk_phonenumber_view' => 'tel:+4930123',
        'knk_phonenumber_value' => 'tel:+4930123',
        'knk_mobilenumber_view' => 'tel:+49152123',
        'knk_mobilenumber_value' => 'tel:+49152123',
    ] as $key => $uri) {
        $html = $render($key);
        if (strpos($html, 'href="' . $uri . '"') === false || strpos($html, $fields[$key] . '</a>') === false ||
            strpos($html, 'aria-label') !== false || strpos($html, 'aria-hidden="true"') === false) {
            throw new RuntimeException('Contact link must expose its visible name and a decorative icon.');
        }
    }
    $address = $render('knk_address');
    if (strpos($address, 'Haus A &amp; B<br') === false || strpos($address, '</a>') !== false ||
        strpos($render('knk_email', false), '<a ') !== false || $render('missing') !== '') {
        throw new RuntimeException('Address, plain text or missing field rendered incorrectly.');
    }
    $mobile = $render('knk_mobilenumber_view', false);
    if (strpos($mobile, 'fa-mobile-screen-button') === false || strpos($mobile, '<a ') !== false) {
        throw new RuntimeException('Unlinked mobile numbers must retain the mobile icon.');
    }
    unset($fields['knk_mobilenumber_value']);
    $plain = $render('knk_mobilenumber_view');
    if (strpos($plain, '<a ') !== false || strpos($plain, $fields['knk_mobilenumber_view']) === false ||
        $render('knk_mobilenumber_value') !== '') {
        throw new RuntimeException('Missing mobile target must leave plain text even when a landline is set.');
    }
    $fields['knk_phonenumber_value'] = '';
    if (strpos($render('knk_phonenumber_view'), '<a ') !== false || $render('knk_phonenumber_value') !== '') {
        throw new RuntimeException('Empty phone target must produce plain text.');
    }
} finally {
    remove_filter('pre_option_knk-kontaktinformationen', $fixture);
}
echo "Contact accessibility checks passed.\n";
