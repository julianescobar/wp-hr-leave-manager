<?php

declare(strict_types=1);

namespace HR\LeaveManager\PostTypes;

class LeaveRequestCPT
{
    public const POST_TYPE = 'hr_leave_request';

    public function register(): void
    {
        add_action('init', [$this, 'registerPostType']);
    }

    public function registerPostType(): void
    {
        register_post_type(self::POST_TYPE, [
            'labels' => [
                'name'               => __('Leave Requests', 'wp-hr-leave-manager'),
                'singular_name'      => __('Leave Request', 'wp-hr-leave-manager'),
                'add_new'            => __('New Request', 'wp-hr-leave-manager'),
                'add_new_item'       => __('Add Leave Request', 'wp-hr-leave-manager'),
                'edit_item'          => __('Edit Leave Request', 'wp-hr-leave-manager'),
                'view_item'          => __('View Leave Request', 'wp-hr-leave-manager'),
                'search_items'       => __('Search Leave Requests', 'wp-hr-leave-manager'),
                'not_found'          => __('No leave requests found', 'wp-hr-leave-manager'),
                'not_found_in_trash' => __('No leave requests in trash', 'wp-hr-leave-manager'),
            ],
            'public'             => false,
            'show_ui'            => true,
            'show_in_menu'       => false,
            'capabilities'       => [
                'create_posts' => 'do_not_allow',
            ],
            'map_meta_cap'       => true,
            'supports'           => ['title', 'author'],
            'register_meta_box_cb' => [$this, 'registerMetaBoxes'],
            'rewrite'            => false,
            'query_var'          => false,
        ]);
    }

    public function registerMetaBoxes(): void
    {
        add_meta_box(
            'hr_leave_request_details',
            __('Leave Request Details', 'wp-hr-leave-manager'),
            [$this, 'renderMetaBox'],
            self::POST_TYPE,
            'normal',
            'high'
        );
    }

    public function renderMetaBox(\WP_Post $post): void
    {
        $fields = [
            __('Employee ID', 'wp-hr-leave-manager')      => get_post_meta($post->ID, '_hr_employee_id', true),
            __('Leave Type', 'wp-hr-leave-manager')        => get_post_meta($post->ID, '_hr_leave_type', true),
            __('Start Date', 'wp-hr-leave-manager')        => get_post_meta($post->ID, '_hr_start_date', true),
            __('End Date', 'wp-hr-leave-manager')          => get_post_meta($post->ID, '_hr_end_date', true),
            __('Working Days', 'wp-hr-leave-manager')      => get_post_meta($post->ID, '_hr_days', true),
            __('Status', 'wp-hr-leave-manager')            => get_post_meta($post->ID, '_hr_status', true) ?: 'pending',
            __('Notes', 'wp-hr-leave-manager')             => get_post_meta($post->ID, '_hr_notes', true),
        ];

        echo '<table class="form-table">';
        foreach ($fields as $label => $value) {
            printf(
                '<tr><th><label>%s</label></th><td>%s</td></tr>',
                esc_html($label),
                esc_html($value ?: '—')
            );
        }
        echo '</table>';
    }
}
