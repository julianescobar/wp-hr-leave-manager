<?php

declare(strict_types=1);

namespace HR\LeaveManager\Repositories;

use HR\LeaveManager\Contracts\LeaveRequestRepositoryInterface;
use HR\LeaveManager\Models\LeaveRequest;
use HR\LeaveManager\PostTypes\LeaveRequestCPT;

class LeaveRequestRepository implements LeaveRequestRepositoryInterface
{
    public function findById(int $id): ?LeaveRequest
    {
        $post = get_post($id);

        if (!$post || $post->post_type !== LeaveRequestCPT::POST_TYPE) {
            return null;
        }

        return $this->postToModel($post);
    }

    public function findByEmployee(int $employeeId, ?string $status = null): array
    {
        $args = [
            'post_type'      => LeaveRequestCPT::POST_TYPE,
            'posts_per_page' => -1,
            'meta_query'     => [
                ['key' => '_hr_employee_id', 'value' => $employeeId],
            ],
            'orderby'  => 'meta_value',
            'meta_key' => '_hr_start_date',
            'order'    => 'ASC',
        ];

        if ($status) {
            $args['meta_query'][] = ['key' => '_hr_status', 'value' => $status];
        }

        $query = new \WP_Query($args);
        $requests = [];

        foreach ($query->posts as $post) {
            $requests[] = $this->postToModel($post);
        }

        return $requests;
    }

    public function findOverlapping(int $employeeId, \DateTimeImmutable $start, \DateTimeImmutable $end, ?int $excludeId = null): array
    {
        global $wpdb;

        $sql = "
            SELECT p.ID FROM {$wpdb->posts} p
            INNER JOIN {$wpdb->postmeta} emp ON p.ID = emp.post_id AND emp.meta_key = '_hr_employee_id'
            INNER JOIN {$wpdb->postmeta} st ON p.ID = st.post_id AND st.meta_key = '_hr_start_date'
            INNER JOIN {$wpdb->postmeta} ed ON p.ID = ed.post_id AND ed.meta_key = '_hr_end_date'
            INNER JOIN {$wpdb->postmeta} stat ON p.ID = stat.post_id AND stat.meta_key = '_hr_status'
            WHERE p.post_type = %s
            AND emp.meta_value = %d
            AND stat.meta_value IN ('pending', 'approved')
            AND st.meta_value <= %s
            AND ed.meta_value >= %s
        ";

        $params = [
            LeaveRequestCPT::POST_TYPE,
            $employeeId,
            $end->format('Y-m-d'),
            $start->format('Y-m-d'),
        ];

        if ($excludeId) {
            $sql .= " AND p.ID != %d";
            $params[] = $excludeId;
        }

        $sql .= " ORDER BY st.meta_value ASC";
        $results = $wpdb->get_results($wpdb->prepare($sql, $params));

        $requests = [];
        foreach ($results as $row) {
            $request = $this->findById((int) $row->ID);
            if ($request) {
                $requests[] = $request;
            }
        }

        return $requests;
    }

    public function findPendingByEmployee(int $employeeId): array
    {
        return $this->findByEmployee($employeeId, 'pending');
    }

    public function countByStatus(): array
    {
        global $wpdb;

        $results = $wpdb->get_results($wpdb->prepare(
            "SELECT pm.meta_value AS status, COUNT(*) AS total
            FROM {$wpdb->postmeta} pm
            INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
            WHERE pm.meta_key = '_hr_status'
            AND p.post_type = %s
            AND p.post_status = 'publish'
            GROUP BY pm.meta_value",
            LeaveRequestCPT::POST_TYPE
        ));

        $counts = ['pending' => 0, 'approved' => 0, 'rejected' => 0, 'sync_pending' => 0];

        foreach ($results as $row) {
            if (isset($counts[$row->status])) {
                $counts[$row->status] = (int) $row->total;
            }
        }

        return $counts;
    }

    public function getRequestsReport(?int $employeeId, ?string $leaveType, ?string $dateFrom, ?string $dateTo): array
    {
        global $wpdb;

        $sql = "
            SELECT
                emp.meta_value AS employee_id,
                type.meta_value AS leave_type,
                stat.meta_value AS status,
                SUM(CAST(days.meta_value AS UNSIGNED)) AS total_days,
                COUNT(p.ID) AS total_requests
            FROM {$wpdb->posts} p
            INNER JOIN {$wpdb->postmeta} emp ON p.ID = emp.post_id AND emp.meta_key = '_hr_employee_id'
            INNER JOIN {$wpdb->postmeta} type ON p.ID = type.post_id AND type.meta_key = '_hr_leave_type'
            INNER JOIN {$wpdb->postmeta} stat ON p.ID = stat.post_id AND stat.meta_key = '_hr_status'
            INNER JOIN {$wpdb->postmeta} days ON p.ID = days.post_id AND days.meta_key = '_hr_days'
            INNER JOIN {$wpdb->postmeta} start_date ON p.ID = start_date.post_id AND start_date.meta_key = '_hr_start_date'
            INNER JOIN {$wpdb->postmeta} end_date ON p.ID = end_date.post_id AND end_date.meta_key = '_hr_end_date'
            WHERE p.post_type = %s
            AND p.post_status = 'publish'
        ";

        $where = [];
        $params = [LeaveRequestCPT::POST_TYPE];

        if ($employeeId) {
            $where[] = "emp.meta_value = %d";
            $params[] = $employeeId;
        }
        if ($leaveType) {
            $where[] = "type.meta_value = %s";
            $params[] = $leaveType;
        }
        if ($dateFrom) {
            $where[] = "start_date.meta_value >= %s";
            $params[] = $dateFrom;
        }
        if ($dateTo) {
            $where[] = "end_date.meta_value <= %s";
            $params[] = $dateTo;
        }

        if (!empty($where)) {
            $sql .= " AND " . implode(' AND ', $where);
        }

        $sql .= " GROUP BY emp.meta_value, type.meta_value, stat.meta_value ORDER BY emp.meta_value";

        $results = $wpdb->get_results($wpdb->prepare($sql, $params));

        return $results ?: [];
    }

    public function save(LeaveRequest $request): int
    {
        $postData = [
            'post_title'  => sprintf(
                __('Leave %s — #%d', 'wp-hr-leave-manager'),
                $request->leaveType->label(),
                $request->employeeId
            ),
            'post_type'   => LeaveRequestCPT::POST_TYPE,
            'post_status' => 'publish',
            'post_author' => 1,
        ];

        if ($request->id) {
            $postData['ID'] = $request->id;
            $postId = wp_update_post($postData, true);
        } else {
            $postId = wp_insert_post($postData, true);
        }

        if (is_wp_error($postId)) {
            throw new \RuntimeException($postId->get_error_message());
        }

        update_post_meta($postId, '_hr_employee_id', $request->employeeId);
        update_post_meta($postId, '_hr_leave_type', $request->leaveType->value);
        update_post_meta($postId, '_hr_start_date', $request->startDate->format('Y-m-d'));
        update_post_meta($postId, '_hr_end_date', $request->endDate->format('Y-m-d'));
        update_post_meta($postId, '_hr_days', $request->days);
        update_post_meta($postId, '_hr_status', $request->status);
        update_post_meta($postId, '_hr_notes', $request->notes ?? '');

        if ($request->syncStatus) {
            update_post_meta($postId, '_hr_sync_status', $request->syncStatus);
        }

        return (int) $postId;
    }

    public function updateStatus(int $id, string $status): bool
    {
        return (bool) update_post_meta($id, '_hr_status', $status);
    }

    private function postToModel(\WP_Post $post): LeaveRequest
    {
        return LeaveRequest::fromArray([
            'id'          => $post->ID,
            'employee_id' => (int) get_post_meta($post->ID, '_hr_employee_id', true),
            'leave_type'  => get_post_meta($post->ID, '_hr_leave_type', true),
            'start_date'  => get_post_meta($post->ID, '_hr_start_date', true),
            'end_date'    => get_post_meta($post->ID, '_hr_end_date', true),
            'days'        => (int) get_post_meta($post->ID, '_hr_days', true),
            'status'      => get_post_meta($post->ID, '_hr_status', true) ?: 'pending',
            'notes'       => get_post_meta($post->ID, '_hr_notes', true) ?: null,
            'created_at'  => $post->post_date,
            'sync_status' => get_post_meta($post->ID, '_hr_sync_status', true) ?: null,
        ]);
    }
}
