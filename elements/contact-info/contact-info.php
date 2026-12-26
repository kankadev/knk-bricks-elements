<?php

if (!defined('ABSPATH')) {
    exit();
}

class KNK_Contact_Info_Element extends KNK_Base_Element
{
    public $name = 'knk-contact-info';
    public $icon = 'ti-info-alt';
    public $css_selector = '.knk-contact-info';

    public function get_label()
    {
        return esc_html__('Kontaktinformation', 'bricks');
    }

    public function set_controls()
    {
        $options = get_option('knk-kontaktinformationen');
        $choices = [];

        if (is_array($options)) {
            foreach ($options as $key => $value) {
                if (!empty($value)) {
                    $choices[$key] = ucfirst(str_replace('_', ' ', $key));
                }
            }
        }

        $this->controls['info_type'] = [
            'tab' => 'content',
            'label' => esc_html__('Kontaktinformation', 'bricks'),
            'type' => 'select',
            'options' => $choices,
            'default' => key($choices),
            'clearable' => false,
            'description' => __('Welche Information aus <a href="/wp-admin/admin.php?page=knk-kontaktinformationen" target="_blank">KNK Optionen > Kontaktinformationen</a> soll angezeigt werden?', 'bricks'),
        ];

        $this->controls['linking'] = [
            'tab' => 'content',
            'label' => esc_html__('Verlinken?', 'bricks'),
            'type' => 'checkbox',
            'inline' => true,
            'small' => true,
            'default' => true,
            'description' => esc_html__('Wenn aktiviert, wird die Kontaktinformation verlinkt.', 'bricks'),
        ];

        $this->controls['icons'] = [
            'tab' => 'content',
            'label' => esc_html__('Icon anzeigen?', 'bricks'),
            'type' => 'checkbox',
            'inline' => true,
            'small' => true,
            'default' => true,
            'description' => esc_html__('Wenn aktiviert, wird das Icon angezeigt.', 'bricks'),
        ];
    }

    public function render()
    {
        $options = get_option('knk-kontaktinformationen', []);
        $type = $this->settings['info_type'] ?? '';
        $value = $options[$type] ?? '';
        if (!is_string($value) || trim($value) === '') {
            return;
        }

        $phoneTargets = [
            'knk_phonenumber_view' => 'knk_phonenumber_value',
            'knk_phonenumber_value' => 'knk_phonenumber_value',
            'knk_mobilenumber_view' => 'knk_mobilenumber_value',
            'knk_mobilenumber_value' => 'knk_mobilenumber_value',
        ];
        $href = '';
        if (!empty($this->settings['linking'])) {
            if ($type === 'knk_email' && is_email($value)) {
                $href = 'mailto:' . $value;
            } elseif (isset($phoneTargets[$type])) {
                $number = $options[$phoneTargets[$type]] ?? '';
                if (is_string($number) && trim($number) !== '') {
                    $href = 'tel:' . trim($number);
                }
            } elseif ($type !== 'knk_address') {
                $href = esc_url($value);
            }
        }

        echo '<div class="knk-contact-info ' . esc_attr($type) . '">';
        if ($href !== '') {
            echo '<a href="' . esc_url($href) . '">';
        }
        $icons = [
            'knk_email' => 'fa-envelope',
            'knk_phonenumber_view' => 'fa-phone',
            'knk_phonenumber_value' => 'fa-phone',
            'knk_mobilenumber_view' => 'fa-mobile-screen-button',
            'knk_mobilenumber_value' => 'fa-mobile-screen-button',
            'knk_address' => 'fa-map-marker-alt',
        ];
        if (!empty($this->settings['icons']) && isset($icons[$type])) {
            echo '<i class="fa-solid ' . $icons[$type] . '" aria-hidden="true"></i> ';
        }
        echo $type === 'knk_address' ? nl2br(esc_html($value)) : esc_html($value);
        if ($href !== '') {
            echo '</a>';
        }
        echo '</div>';
    }
}
