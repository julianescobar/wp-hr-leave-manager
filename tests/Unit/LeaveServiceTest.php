<?php

declare(strict_types=1);

namespace HR\LeaveManager\Tests\Unit;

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
use HR\LeaveManager\Models\ContractType;
use HR\LeaveManager\Models\Employee;
use HR\LeaveManager\Models\LeaveRequest;
use HR\LeaveManager\Models\LeaveType;
use HR\LeaveManager\Services\AccumulationService;
use HR\LeaveManager\Services\CalendarService;
use HR\LeaveManager\Services\LeaveService;
use PHPUnit\Framework\TestCase;

class LeaveServiceTest extends TestCase
{
    private LeaveService $service;
    private LeaveRequestRepositoryInterface $requestRepo;
    private EmployeeRepositoryInterface $employeeRepo;

    protected function setUp(): void
    {
        $this->requestRepo  = $this->createMock(LeaveRequestRepositoryInterface::class);
        $this->employeeRepo = $this->createMock(EmployeeRepositoryInterface::class);
        $calendar            = $this->createMock(CalendarService::class);
        $accumulation        = $this->createMock(AccumulationService::class);

        $this->service = new LeaveService(
            $this->requestRepo,
            $this->employeeRepo,
            $calendar,
            $accumulation,
        );
    }

    public function testCreateVacationRequestSuccess(): void
    {
        $employee = new Employee(1, 'Ana', ContractType::FullTime, new \DateTimeImmutable('2024-01-01'), vacationBalance: 10);

        $this->employeeRepo->method('findById')->with(1)->willReturn($employee);
        $this->requestRepo->method('findPendingByEmployee')->with(1)->willReturn([]);
        $this->requestRepo->method('findOverlapping')->willReturn([]);
        $this->requestRepo->method('save')->willReturn(1);
        $this->requestRepo->method('findById')->with(1)->willReturn(
            new LeaveRequest(1, 1, LeaveType::Vacation, new \DateTimeImmutable('2026-08-10'), new \DateTimeImmutable('2026-08-14'), 5)
        );

        $result = $this->service->createRequest(1, 'vacation', new \DateTimeImmutable('2026-08-10'), new \DateTimeImmutable('2026-08-14'));

        $this->assertInstanceOf(LeaveRequest::class, $result);
    }

    public function testCreateSickRequestNoBalanceCheck(): void
    {
        $employee = new Employee(2, 'Carlos', ContractType::PartTime, new \DateTimeImmutable('2025-06-01'));

        $this->employeeRepo->method('findById')->with(2)->willReturn($employee);
        $this->requestRepo->method('findPendingByEmployee')->with(2)->willReturn([]);
        $this->requestRepo->method('findOverlapping')->willReturn([]);
        $this->requestRepo->method('save')->willReturn(3);
        $this->requestRepo->method('findById')->with(3)->willReturn(
            new LeaveRequest(3, 2, LeaveType::Sick, new \DateTimeImmutable('2026-07-22'), new \DateTimeImmutable('2026-07-23'), 2)
        );

        $result = $this->service->createRequest(2, 'sick', new \DateTimeImmutable('2026-07-22'), new \DateTimeImmutable('2026-07-23'));

        $this->assertInstanceOf(LeaveRequest::class, $result);
    }

    public function testEmployeeNotFound(): void
    {
        $this->employeeRepo->method('findById')->with(99)->willReturn(null);

        $this->expectException(EmployeeNotFoundException::class);

        $this->service->createRequest(99, 'vacation', new \DateTimeImmutable('2026-08-10'), new \DateTimeImmutable('2026-08-14'));
    }

    public function testInvalidDateRange(): void
    {
        $employee = new Employee(1, 'Ana', ContractType::FullTime, new \DateTimeImmutable('2024-01-01'));
        $this->employeeRepo->method('findById')->with(1)->willReturn($employee);

        $this->expectException(InvalidDateRangeException::class);

        $this->service->createRequest(1, 'vacation', new \DateTimeImmutable('2026-08-14'), new \DateTimeImmutable('2026-08-10'));
    }

    public function testNoWorkingDays(): void
    {
        $employee = new Employee(1, 'Ana', ContractType::FullTime, new \DateTimeImmutable('2024-01-01'));
        $this->employeeRepo->method('findById')->with(1)->willReturn($employee);

        $this->expectException(NoWorkingDaysException::class);

        $this->service->createRequest(1, 'vacation', new \DateTimeImmutable('2026-07-25'), new \DateTimeImmutable('2026-07-26'));
    }

    public function testPendingLimitReached(): void
    {
        $employee = new Employee(3, 'María', ContractType::FullTime, new \DateTimeImmutable('2023-03-10'));
        $existing = [new LeaveRequest(5, 3, LeaveType::Vacation, new \DateTimeImmutable('2026-09-01'), new \DateTimeImmutable('2026-09-05'), 5)];

        $this->employeeRepo->method('findById')->with(3)->willReturn($employee);
        $this->requestRepo->method('findPendingByEmployee')->with(3)->willReturn($existing);

        $this->expectException(PendingLimitException::class);

        $this->service->createRequest(3, 'vacation', new \DateTimeImmutable('2026-10-01'), new \DateTimeImmutable('2026-10-03'));
    }

    public function testOverlapRejection(): void
    {
        $employee = new Employee(1, 'Ana', ContractType::FullTime, new \DateTimeImmutable('2024-01-01'), vacationBalance: 10);
        $existing = [new LeaveRequest(2, 1, LeaveType::Vacation, new \DateTimeImmutable('2026-08-10'), new \DateTimeImmutable('2026-08-14'), 5, 'approved')];

        $this->employeeRepo->method('findById')->with(1)->willReturn($employee);
        $this->requestRepo->method('findPendingByEmployee')->with(1)->willReturn([]);
        $this->requestRepo->method('findOverlapping')->willReturn([$existing[0]]);

        $this->expectException(OverlapException::class);

        $this->service->createRequest(1, 'vacation', new \DateTimeImmutable('2026-08-12'), new \DateTimeImmutable('2026-08-16'));
    }

    public function testPriorityOverlapAllowed(): void
    {
        $employee = new Employee(1, 'Ana', ContractType::FullTime, new \DateTimeImmutable('2024-01-01'));
        $existing = [new LeaveRequest(2, 1, LeaveType::Vacation, new \DateTimeImmutable('2026-08-10'), new \DateTimeImmutable('2026-08-14'), 5, 'approved')];

        $this->employeeRepo->method('findById')->with(1)->willReturn($employee);
        $this->requestRepo->method('findPendingByEmployee')->with(1)->willReturn([]);
        $this->requestRepo->method('findOverlapping')->willReturn([$existing[0]]);
        $this->requestRepo->method('save')->willReturn(6);
        $this->requestRepo->method('findById')->with(6)->willReturn(
            new LeaveRequest(6, 1, LeaveType::Sick, new \DateTimeImmutable('2026-08-12'), new \DateTimeImmutable('2026-08-14'), 3)
        );

        $result = $this->service->createRequest(1, 'sick', new \DateTimeImmutable('2026-08-12'), new \DateTimeImmutable('2026-08-14'));

        $this->assertInstanceOf(LeaveRequest::class, $result);
    }

    public function testInsufficientBalance(): void
    {
        $employee = new Employee(1, 'Ana', ContractType::FullTime, new \DateTimeImmutable('2024-01-01'), vacationBalance: 2);

        $this->employeeRepo->method('findById')->with(1)->willReturn($employee);
        $this->requestRepo->method('findPendingByEmployee')->with(1)->willReturn([]);
        $this->requestRepo->method('findOverlapping')->willReturn([]);

        $this->expectException(InsufficientBalanceException::class);

        $this->service->createRequest(1, 'vacation', new \DateTimeImmutable('2026-08-10'), new \DateTimeImmutable('2026-08-14'));
    }

    public function testApproveRequest(): void
    {
        $request = new LeaveRequest(1, 1, LeaveType::Vacation, new \DateTimeImmutable('2026-08-10'), new \DateTimeImmutable('2026-08-14'), 5);

        $this->requestRepo->method('findById')->with(1)->willReturn($request);
        $this->requestRepo->method('updateStatus')->with(1, 'approved')->willReturn(true);

        $employee = new Employee(1, 'Ana', ContractType::FullTime, new \DateTimeImmutable('2024-01-01'), vacationBalance: 10);
        $this->employeeRepo->method('findById')->with(1)->willReturn($employee);

        $this->requestRepo->method('findById')->with(1)->willReturn(
            new LeaveRequest(1, 1, LeaveType::Vacation, new \DateTimeImmutable('2026-08-10'), new \DateTimeImmutable('2026-08-14'), 5, 'approved')
        );

        $result = $this->service->approve(1);

        $this->assertSame('approved', $result->status);
    }

    public function testRejectRequest(): void
    {
        $request = new LeaveRequest(1, 1, LeaveType::Vacation, new \DateTimeImmutable('2026-08-10'), new \DateTimeImmutable('2026-08-14'), 5);

        $this->requestRepo->method('findById')->with(1)->willReturn($request);
        $this->requestRepo->method('updateStatus')->with(1, 'rejected')->willReturn(true);

        $this->requestRepo->method('findById')->with(1)->willReturn(
            new LeaveRequest(1, 1, LeaveType::Vacation, new \DateTimeImmutable('2026-08-10'), new \DateTimeImmutable('2026-08-14'), 5, 'rejected')
        );

        $result = $this->service->reject(1);

        $this->assertSame('rejected', $result->status);
    }

    public function testApproveNonPendingThrows(): void
    {
        $request = new LeaveRequest(1, 1, LeaveType::Vacation, new \DateTimeImmutable('2026-08-10'), new \DateTimeImmutable('2026-08-14'), 5, 'approved');

        $this->requestRepo->method('findById')->with(1)->willReturn($request);

        $this->expectException(InvalidStatusTransitionException::class);

        $this->service->approve(1);
    }

    public function testApproveNonExistentThrows(): void
    {
        $this->requestRepo->method('findById')->with(999)->willReturn(null);

        $this->expectException(RequestNotFoundException::class);

        $this->service->approve(999);
    }
}
