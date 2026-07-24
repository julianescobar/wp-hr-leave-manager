<?php

declare(strict_types=1);

namespace HR\LeaveManager\Admin;

use HR\LeaveManager\Contracts\EmployeeRepositoryInterface;
use HR\LeaveManager\Contracts\LeaveRequestRepositoryInterface;

class ReportsPage
{
    public function __construct(
        private readonly LeaveRequestRepositoryInterface $requestRepository,
        private readonly EmployeeRepositoryInterface $employeeRepository,
    ) {
    }

    public function register(): void
    {
        add_action('admin_menu', [$this, 'addSubmenu'], 20);
    }

    public function addSubmenu(): void
    {
        add_submenu_page(
            'hr-leave-manager',
            __('Reports', 'wp-hr-leave-manager'),
            __('Reports', 'wp-hr-leave-manager'),
            'manage_options',
            'hr-leave-reports',
            [$this, 'render'],
        );
    }

    public function render(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Unauthorized.', 'wp-hr-leave-manager'));
        }

        $employeeId = isset($_GET['employee_id']) ? (int) $_GET['employee_id'] : null;
        $leaveType  = isset($_GET['leave_type']) ? sanitize_text_field($_GET['leave_type']) : null;
        $dateFrom   = isset($_GET['date_from']) ? sanitize_text_field($_GET['date_from']) : null;
        $dateTo     = isset($_GET['date_to']) ? sanitize_text_field($_GET['date_to']) : null;

        $reportData = $this->requestRepository->getRequestsReport($employeeId, $leaveType, $dateFrom, $dateTo);
        $employees = $this->employeeRepository->findAll();

        include HR_LM_PATH . 'templates/admin-reports.php';
    }
}
