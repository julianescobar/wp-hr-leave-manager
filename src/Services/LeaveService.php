<?php

declare(strict_types=1);

namespace HR\LeaveManager\Services;

use HR\LeaveManager\Contracts\EmployeeRepositoryInterface;
use HR\LeaveManager\Contracts\LeaveRequestRepositoryInterface;
use HR\LeaveManager\Exceptions\AdvanceNoticeException;
use HR\LeaveManager\Exceptions\EmployeeNotFoundException;
use HR\LeaveManager\Exceptions\InsufficientBalanceException;
use HR\LeaveManager\Exceptions\InvalidDateRangeException;
use HR\LeaveManager\Exceptions\InvalidStatusTransitionException;
use HR\LeaveManager\Exceptions\NoWorkingDaysException;
use HR\LeaveManager\Exceptions\OverlapException;
use HR\LeaveManager\Exceptions\PendingLimitException;
use HR\LeaveManager\Exceptions\RequestNotFoundException;
use HR\LeaveManager\Models\Employee;
use HR\LeaveManager\Models\LeaveRequest;
use HR\LeaveManager\Models\LeaveStatus;
use HR\LeaveManager\Models\LeaveType;

class LeaveService
{
    private const MIN_ADVANCE_DAYS = 5;

    public function __construct(
        private readonly LeaveRequestRepositoryInterface $requestRepository,
        private readonly EmployeeRepositoryInterface $employeeRepository,
        private readonly CalendarService $calendarService,
        private readonly AccumulationService $accumulationService,
    ) {
    }

    public function createRequest(
        int $employeeId,
        string $leaveType,
        \DateTimeImmutable $startDate,
        \DateTimeImmutable $endDate,
        ?string $notes = null,
    ): LeaveRequest {
        $type = LeaveType::from($leaveType);
        $employee = $this->employeeRepository->findById($employeeId);

        if (!$employee) {
            throw new EmployeeNotFoundException($employeeId);
        }

        if ($endDate < $startDate) {
            throw new InvalidDateRangeException();
        }

        $days = $this->calendarService->calculateWorkingDays($startDate, $endDate);

        if ($days <= 0) {
            throw new NoWorkingDaysException();
        }

        $this->validateAdvanceNotice($type, $startDate);
        $this->validatePendingLimit($employeeId);
        $this->validateNoOverlap($employeeId, $type, $startDate, $endDate);
        $this->validateBalance($employee, $type, $days);

        $request = new LeaveRequest(
            id: 0,
            employeeId: $employeeId,
            leaveType: $type,
            startDate: $startDate,
            endDate: $endDate,
            days: $days,
            status: LeaveStatus::PENDING,
            notes: $notes,
        );

        $requestId = $this->requestRepository->save($request);
        $savedRequest = $this->requestRepository->findById($requestId);

        if ($savedRequest) {
            do_action('hr_vacation_request_submitted', $savedRequest->id, $employeeId, $leaveType, $startDate->format('Y-m-d'), $endDate->format('Y-m-d'), $days);
        }

        return $savedRequest;
    }

    public function approve(int $requestId): LeaveRequest
    {
        $request = $this->requestRepository->findById($requestId);

        if (!$request) {
            throw new RequestNotFoundException($requestId);
        }

        if (!LeaveStatus::canTransition($request->status, LeaveStatus::APPROVED)) {
            throw new InvalidStatusTransitionException($request->status);
        }

        $oldStatus = $request->status;
        $this->requestRepository->updateStatus($requestId, LeaveStatus::APPROVED);

        do_action('hr_vacation_request_status_changed', $requestId, LeaveStatus::APPROVED, $oldStatus);

        if ($request->leaveType->consumesBalance()) {
            $employee = $this->employeeRepository->findById($request->employeeId);

            if ($employee) {
                $this->accumulationService->deductBalance($employee, $request->leaveType, $request->days);
            }
        }

        do_action('hr_vacation_request_approved', $requestId);

        return $this->requestRepository->findById($requestId);
    }

    public function reject(int $requestId, ?string $reason = null): LeaveRequest
    {
        $request = $this->requestRepository->findById($requestId);

        if (!$request) {
            throw new RequestNotFoundException($requestId);
        }

        if (!LeaveStatus::canTransition($request->status, LeaveStatus::REJECTED)) {
            throw new InvalidStatusTransitionException($request->status);
        }

        $oldStatus = $request->status;
        $this->requestRepository->updateStatus($requestId, LeaveStatus::REJECTED);

        do_action('hr_vacation_request_status_changed', $requestId, LeaveStatus::REJECTED, $oldStatus);
        do_action('hr_vacation_request_rejected', $requestId, $reason ?? '');

        return $this->requestRepository->findById($requestId);
    }

    private function validateAdvanceNotice(LeaveType $type, \DateTimeImmutable $startDate): void
    {
        if (!$type->requiresAdvanceNotice()) {
            return;
        }

        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $daysUntilStart = (int) $now->diff($startDate)->format('%r%a');

        if ($daysUntilStart < self::MIN_ADVANCE_DAYS) {
            throw new AdvanceNoticeException(self::MIN_ADVANCE_DAYS);
        }
    }

    private function validatePendingLimit(int $employeeId): void
    {
        $pending = $this->requestRepository->findPendingByEmployee($employeeId);

        if (!empty($pending)) {
            throw new PendingLimitException();
        }
    }

    private function validateNoOverlap(int $employeeId, LeaveType $type, \DateTimeImmutable $startDate, \DateTimeImmutable $endDate): void
    {
        $overlapping = $this->requestRepository->findOverlapping($employeeId, $startDate, $endDate);

        foreach ($overlapping as $existing) {
            $existingType = $existing->leaveType;

            if ($type->isPriority() && !$existingType->isPriority()) {
                continue;
            }

            if (!$type->isPriority() && $existingType->isPriority()) {
                continue;
            }

            throw new OverlapException();
        }
    }

    private function validateBalance(Employee $employee, LeaveType $type, int $days): void
    {
        if (!$type->consumesBalance()) {
            return;
        }

        $available = match ($type) {
            LeaveType::Vacation => $employee->vacationBalance,
            LeaveType::Personal => $employee->personalBalance,
            default             => 0,
        };

        if ($days > $available) {
            throw new InsufficientBalanceException($available, $days);
        }
    }
}
