<?php

declare(strict_types=1);

namespace HR\LeaveManager\Admin;

class SettingsPage
{
    public const API_KEY_OPTION = 'hr_lm_api_key';

    public function register(): void
    {
        add_action('admin_menu', [$this, 'addSubmenu'], 20);
        add_action('admin_init', [$this, 'registerSettings']);
    }

    public function addSubmenu(): void
    {
        add_submenu_page(
            'hr-leave-manager',
            __('Settings', 'wp-hr-leave-manager'),
            __('Settings', 'wp-hr-leave-manager'),
            'manage_options',
            'hr-leave-settings',
            [$this, 'render'],
        );
    }

    public function registerSettings(): void
    {
        register_setting('hr_lm_settings', self::API_KEY_OPTION, [
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_text_field',
        ]);

        register_setting('hr_lm_settings', 'hr_lm_api_url', [
            'type'              => 'string',
            'sanitize_callback' => 'esc_url_raw',
        ]);

        register_setting('hr_lm_settings', 'hr_lm_holidays', [
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_textarea_field',
        ]);
    }

    public function render(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Unauthorized.', 'wp-hr-leave-manager'));
        }

        $apiKey   = get_option(self::API_KEY_OPTION, '');
        $apiUrl   = get_option('hr_lm_api_url', '');
        $holidays = get_option('hr_lm_holidays', implode("\n", [
            '2026-01-01',
            '2026-05-01',
            '2026-07-20',
            '2026-08-07',
            '2026-10-18',
            '2026-11-01',
            '2026-12-08',
            '2026-12-25',
        ]));

        include HR_LM_PATH . 'templates/admin-settings.php';
    }
}
