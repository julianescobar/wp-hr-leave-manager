<div class="wrap">
    <h1><?php echo esc_html__('Settings', 'wp-hr-leave-manager'); ?></h1>

    <form method="post" action="options.php">
        <?php settings_fields('hr_lm_settings'); ?>

        <table class="form-table">
            <tr>
                <th><label for="api_key"><?php echo esc_html__('API Key', 'wp-hr-leave-manager'); ?></label></th>
                <td>
                    <input type="text" id="api_key" name="hr_lm_api_key" value="<?php echo esc_attr($apiKey); ?>" class="regular-text" autocomplete="off">
                    <p class="description"><?php echo esc_html__('API key for external HR system.', 'wp-hr-leave-manager'); ?></p>
                </td>
            </tr>
            <tr>
                <th><label for="api_url"><?php echo esc_html__('API URL', 'wp-hr-leave-manager'); ?></label></th>
                <td>
                    <input type="url" id="api_url" name="hr_lm_api_url" value="<?php echo esc_attr($apiUrl); ?>" class="regular-text" placeholder="https://api.example.com">
                    <p class="description"><?php echo esc_html__('Base URL of the external HR API.', 'wp-hr-leave-manager'); ?></p>
                </td>
            </tr>
            <tr>
                <th><label for="holidays"><?php echo esc_html__('Holidays', 'wp-hr-leave-manager'); ?></label></th>
                <td>
                    <textarea id="holidays" name="hr_lm_holidays" rows="6" class="large-text"><?php echo esc_textarea($holidays); ?></textarea>
                    <p class="description"><?php echo esc_html__('One date per line (YYYY-MM-DD). Excluded from working day calculations.', 'wp-hr-leave-manager'); ?></p>
                </td>
            </tr>
        </table>

        <?php submit_button(); ?>
    </form>
</div>
