<?php

declare(strict_types=1);

namespace HR\LeaveManager\Services;

use HR\LeaveManager\Contracts\LeaveRequestRepositoryInterface;

class ApiService
{
    private const TIMEOUT = 10;
    private const API_KEY_OPTION = 'hr_lm_api_key';

    public function __construct(
        private readonly LeaveRequestRepositoryInterface $requestRepository,
    ) {
    }

    public function syncSubmitted(int $requestId, int $employeeId, string $leaveType, string $startDate, string $endDate, int $days): void
    {
        $result = $this->post('/api/v1/leave-requests', [
            'request_id'  => $requestId,
            'employee_id' => $employeeId,
            'leave_type'  => $leaveType,
            'start_date'  => $startDate,
            'end_date'    => $endDate,
            'days'        => $days,
        ]);

        if (is_wp_error($result)) {
            $this->markSyncPending($requestId);
        }
    }

    public function syncApproved(int $requestId): void
    {
        $result = $this->patch("/api/v1/leave-requests/{$requestId}", [
            'status' => 'approved',
        ]);

        if (is_wp_error($result)) {
            $this->markSyncPending($requestId);
        }
    }

    public function syncRejected(int $requestId, string $reason = ''): void
    {
        $result = $this->patch("/api/v1/leave-requests/{$requestId}", [
            'status' => 'rejected',
            'reason' => $reason,
        ]);

        if (is_wp_error($result)) {
            $this->markSyncPending($requestId);
        }
    }

    public function retryPending(): void
    {
        $pending = get_posts([
            'post_type'      => 'hr_leave_request',
            'posts_per_page' => 10,
            'meta_key'       => '_hr_sync_status',
            'meta_value'     => 'sync_pending',
        ]);

        foreach ($pending as $post) {
            $payload = [
                'request_id'  => $post->ID,
                'employee_id' => get_post_meta($post->ID, '_hr_employee_id', true),
                'leave_type'  => get_post_meta($post->ID, '_hr_leave_type', true),
                'start_date'  => get_post_meta($post->ID, '_hr_start_date', true),
                'end_date'    => get_post_meta($post->ID, '_hr_end_date', true),
                'days'        => get_post_meta($post->ID, '_hr_days', true),
                'status'      => get_post_meta($post->ID, '_hr_status', true),
            ];

            $result = $this->post('/api/v1/leave-requests', $payload);

            if (!is_wp_error($result)) {
                update_post_meta($post->ID, '_hr_sync_status', 'synced');
            }
        }
    }

    private function getBaseUrl(): string
    {
        return rtrim(get_option('hr_lm_api_url', ''), '/');
    }

    private function getApiKey(): string
    {
        return (string) get_option(self::API_KEY_OPTION, '');
    }

    private function post(string $endpoint, array $data)
    {
        $url = $this->getBaseUrl() . $endpoint;

        if (empty($url)) {
            return new \WP_Error('no_url', 'API URL not configured');
        }

        return wp_remote_post($url, [
            'timeout' => self::TIMEOUT,
            'headers' => [
                'Content-Type' => 'application/json',
                'X-API-Key'    => $this->getApiKey(),
            ],
            'body' => wp_json_encode($data),
        ]);
    }

    private function patch(string $endpoint, array $data)
    {
        $url = $this->getBaseUrl() . $endpoint;

        if (empty($url)) {
            return new \WP_Error('no_url', 'API URL not configured');
        }

        return wp_remote_request($url, [
            'method'  => 'PATCH',
            'timeout' => self::TIMEOUT,
            'headers' => [
                'Content-Type' => 'application/json',
                'X-API-Key'    => $this->getApiKey(),
            ],
            'body' => wp_json_encode($data),
        ]);
    }

    private function markSyncPending(int $requestId): void
    {
        update_post_meta($requestId, '_hr_sync_status', 'sync_pending');

        if (!wp_next_scheduled('hr_lm_retry_sync')) {
            wp_schedule_event(time(), 'hourly', 'hr_lm_retry_sync');
        }
    }
}
