<?php

declare(strict_types=1);

namespace HR\LeaveManager\Hooks;

use HR\LeaveManager\Services\ApiService;
use HR\LeaveManager\Services\LeaveService;

class LeaveHooks
{
    public function __construct(
        private readonly LeaveService $leaveService,
        private readonly ApiService $apiService,
    ) {
    }

    public function register(): void
    {
        add_action('admin_post_hr_lm_approve_request', [$this, 'handleApprove']);
        add_action('admin_post_hr_lm_reject_request', [$this, 'handleReject']);
        add_action('admin_post_hr_lm_create_request', [$this, 'handleCreate']);
        add_action('hr_vacation_request_approved', [$this->apiService, 'syncApproved'], 10, 1);
        add_action('hr_vacation_request_rejected', [$this->apiService, 'syncRejected'], 10, 2);
        add_action('hr_vacation_request_submitted', [$this->apiService, 'syncSubmitted'], 10, 6);
    }

    public function handleApprove(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Unauthorized.', 'wp-hr-leave-manager'));
        }

        $requestId = (int) ($_POST['request_id'] ?? 0);

        if (!wp_verify_nonce($_POST['hr_lm_nonce'] ?? '', 'hr_lm_approve_' . $requestId)) {
            wp_die(esc_html__('Security check failed.', 'wp-hr-leave-manager'));
        }

        try {
            $this->leaveService->approve($requestId);
            wp_safe_redirect(admin_url('admin.php?page=hr-leave-manager&approved=1'));
        } catch (\Throwable $e) {
            wp_die(esc_html($e->getMessage()));
        }

        exit;
    }

    public function handleReject(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Unauthorized.', 'wp-hr-leave-manager'));
        }

        $requestId = (int) ($_POST['request_id'] ?? 0);

        if (!wp_verify_nonce($_POST['hr_lm_nonce'] ?? '', 'hr_lm_reject_' . $requestId)) {
            wp_die(esc_html__('Security check failed.', 'wp-hr-leave-manager'));
        }

        try {
            $this->leaveService->reject($requestId);
            wp_safe_redirect(admin_url('admin.php?page=hr-leave-manager&rejected=1'));
        } catch (\Throwable $e) {
            wp_die(esc_html($e->getMessage()));
        }

        exit;
    }

    public function handleCreate(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Unauthorized.', 'wp-hr-leave-manager'));
        }

        if (!wp_verify_nonce($_POST['hr_lm_nonce'] ?? '', 'hr_lm_create_request')) {
            wp_die(esc_html__('Security check failed.', 'wp-hr-leave-manager'));
        }

        $employeeId = (int) ($_POST['employee_id'] ?? 0);
        $leaveType  = sanitize_text_field($_POST['leave_type'] ?? '');
        $startDate  = sanitize_text_field($_POST['start_date'] ?? '');
        $endDate    = sanitize_text_field($_POST['end_date'] ?? '');
        $notes      = sanitize_textarea_field($_POST['notes'] ?? '');

        if (!$employeeId || !$leaveType || !$startDate || !$endDate) {
            wp_safe_redirect(admin_url('admin.php?page=hr-leave-manager&error=' . urlencode(__('Missing required fields.', 'wp-hr-leave-manager'))));
            exit;
        }

        try {
            $this->leaveService->createRequest(
                $employeeId,
                $leaveType,
                new \DateTimeImmutable($startDate),
                new \DateTimeImmutable($endDate),
                $notes ?: null,
            );
            wp_safe_redirect(admin_url('admin.php?page=hr-leave-manager&created=1'));
        } catch (\Throwable $e) {
            wp_safe_redirect(admin_url('admin.php?page=hr-leave-manager&error=' . urlencode($e->getMessage())));
        }

        exit;
    }
}
