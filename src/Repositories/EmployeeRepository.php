<?php

declare(strict_types=1);

namespace HR\LeaveManager\Repositories;

use HR\LeaveManager\Contracts\EmployeeRepositoryInterface;
use HR\LeaveManager\Models\ContractType;
use HR\LeaveManager\Models\Employee;

class EmployeeRepository implements EmployeeRepositoryInterface
{
    private const OPTION_KEY = 'hr_lm_employees';

    public function findAll(): array
    {
        $data = get_option(self::OPTION_KEY, []);

        if (empty($data)) {
            return $this->seedDefaultEmployees();
        }

        return array_map(fn (array $item) => Employee::fromArray($item), $data);
    }

    public function findById(int $id): ?Employee
    {
        foreach ($this->findAll() as $employee) {
            if ($employee->id === $id) {
                return $employee;
            }
        }

        return null;
    }

    public function save(Employee $employee): void
    {
        $employees = $this->findAll();
        $found = false;

        foreach ($employees as $i => $emp) {
            if ($emp->id === $employee->id) {
                $employees[$i] = $employee;
                $found = true;
                break;
            }
        }

        if (!$found) {
            $employees[] = $employee;
        }

        update_option(self::OPTION_KEY, array_map(fn (Employee $e) => $e->toArray(), $employees));
    }

    public function saveAll(array $employees): void
    {
        update_option(
            self::OPTION_KEY,
            array_map(fn (Employee $e) => $e->toArray(), $employees)
        );
    }

    public function updateBalance(int $employeeId, string $leaveType, float $days): void
    {
        $employee = $this->findById($employeeId);

        if (!$employee) {
            return;
        }

        $field = match ($leaveType) {
            'vacation' => 'vacationBalance',
            'personal' => 'personalBalance',
            'sick'     => 'sickBalance',
            default    => null,
        };

        if ($field === null) {
            return;
        }

        $employee->{$field} -= $days;
        $this->save($employee);
    }

    public function getConsumptionReport(int $employeeId): array
    {
        global $wpdb;

        $results = $wpdb->get_results($wpdb->prepare(
            "SELECT type.meta_value AS leave_type,
                    SUM(CAST(days.meta_value AS UNSIGNED)) AS used_days
            FROM {$wpdb->postmeta} type
            INNER JOIN {$wpdb->postmeta} days ON type.post_id = days.post_id AND days.meta_key = '_hr_days'
            INNER JOIN {$wpdb->postmeta} emp ON type.post_id = emp.post_id AND emp.meta_key = '_hr_employee_id'
            INNER JOIN {$wpdb->postmeta} stat ON type.post_id = stat.post_id AND stat.meta_key = '_hr_status'
            INNER JOIN {$wpdb->posts} p ON p.ID = type.post_id
            WHERE type.meta_key = '_hr_leave_type'
            AND emp.meta_value = %d
            AND stat.meta_value = 'approved'
            AND p.post_type = 'hr_leave_request'
            AND p.post_status = 'publish'
            GROUP BY type.meta_value",
            $employeeId
        ));

        $report = ['vacation' => 0, 'sick' => 0, 'personal' => 0, 'maternity' => 0];

        foreach ($results as $row) {
            if (isset($report[$row->leave_type])) {
                $report[$row->leave_type] = (int) $row->used_days;
            }
        }

        return $report;
    }

    private function seedDefaultEmployees(): array
    {
        $employees = [
            new Employee(1, 'Ana García', ContractType::FullTime, new \DateTimeImmutable('2024-01-15')),
            new Employee(2, 'Carlos López', ContractType::PartTime, new \DateTimeImmutable('2025-06-01')),
            new Employee(3, 'María Torres', ContractType::FullTime, new \DateTimeImmutable('2023-03-10')),
            new Employee(4, 'Pedro Martínez', ContractType::Temporary, new \DateTimeImmutable('2026-01-20')),
        ];

        $this->saveAll($employees);

        return $employees;
    }
}
