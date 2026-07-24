<?php

declare(strict_types=1);

namespace HR\LeaveManager\Admin;

use HR\LeaveManager\Core\Plugin;

class AdminMenu
{
    public function register(): void
    {
        add_action('admin_menu', [$this, 'addMenu']);
    }

    public function addMenu(): void
    {
        add_menu_page(
            __('HR Leave Manager', 'wp-hr-leave-manager'),
            __('HR Leave', 'wp-hr-leave-manager'),
            'manage_options',
            'hr-leave-manager',
            [$this, 'renderDashboard'],
            'dashicons-calendar-alt',
            30
        );
    }

    public function renderDashboard(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Unauthorized.', 'wp-hr-leave-manager'));
        }

        $plugin = Plugin::instance();
        $requestRepo = $plugin->requestRepository();
        $employeeRepo = $plugin->employeeRepository();

        $employees = $employeeRepo->findAll();
        $counts = $requestRepo->countByStatus();

        $pendingRequests = [];
        $allRequests = get_posts([
            'post_type'      => 'hr_leave_request',
            'posts_per_page' => 50,
            'meta_key'       => '_hr_status',
            'meta_value'     => 'pending',
            'orderby'        => 'date',
            'order'          => 'ASC',
        ]);

        foreach ($allRequests as $post) {
            $pendingRequests[] = [
                'id'          => $post->ID,
                'employee_id' => get_post_meta($post->ID, '_hr_employee_id', true),
                'leave_type'  => get_post_meta($post->ID, '_hr_leave_type', true),
                'start_date'  => get_post_meta($post->ID, '_hr_start_date', true),
                'end_date'    => get_post_meta($post->ID, '_hr_end_date', true),
                'days'        => get_post_meta($post->ID, '_hr_days', true),
            ];
        }

        include HR_LM_PATH . 'templates/admin-dashboard.php';
    }
}
