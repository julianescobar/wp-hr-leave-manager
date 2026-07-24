<?php

declare(strict_types=1);

namespace HR\LeaveManager\Core;

use HR\LeaveManager\Admin\AdminMenu;
use HR\LeaveManager\Admin\ReportsPage;
use HR\LeaveManager\Admin\SettingsPage;
use HR\LeaveManager\Contracts\EmployeeRepositoryInterface;
use HR\LeaveManager\Contracts\LeaveRequestRepositoryInterface;
use HR\LeaveManager\Hooks\LeaveHooks;
use HR\LeaveManager\PostTypes\LeaveRequestCPT;
use HR\LeaveManager\Repositories\EmployeeRepository;
use HR\LeaveManager\Repositories\LeaveRequestRepository;
use HR\LeaveManager\Services\AccumulationService;
use HR\LeaveManager\Services\ApiService;
use HR\LeaveManager\Services\CalendarService;
use HR\LeaveManager\Services\LeaveService;

class Plugin
{
    private static ?Plugin $instance = null;
    private LeaveRequestRepositoryInterface $requestRepository;
    private EmployeeRepositoryInterface $employeeRepository;
    private CalendarService $calendarService;
    private AccumulationService $accumulationService;
    private LeaveService $leaveService;
    private ApiService $apiService;

    public function __construct()
    {
        self::$instance = $this;

        $this->requestRepository   = new LeaveRequestRepository();
        $this->employeeRepository  = new EmployeeRepository();
        $this->calendarService     = new CalendarService();
        $this->accumulationService = new AccumulationService($this->employeeRepository);
        $this->leaveService        = new LeaveService(
            $this->requestRepository,
            $this->employeeRepository,
            $this->calendarService,
            $this->accumulationService,
        );
        $this->apiService          = new ApiService($this->requestRepository);
    }

    public static function instance(): self
    {
        return self::$instance ?? new self();
    }

    public function boot(): void
    {
        $this->recalculateBalances();

        (new LeaveRequestCPT())->register();
        (new LeaveHooks($this->leaveService, $this->apiService))->register();
        (new AdminMenu())->register();
        (new ReportsPage($this->requestRepository, $this->employeeRepository))->register();
        (new SettingsPage())->register();

        add_action('hr_lm_retry_sync', [$this->apiService, 'retryPending']);
    }

    private function recalculateBalances(): void
    {
        $employees = $this->employeeRepository->findAll();
        $asOf = new \DateTimeImmutable('now');

        foreach ($employees as $i => $employee) {
            $employees[$i] = $this->accumulationService->calculateAccruedBalance($employee, $asOf);
        }

        $this->employeeRepository->saveAll($employees);
    }

    public function leaveService(): LeaveService
    {
        return $this->leaveService;
    }

    public function apiService(): ApiService
    {
        return $this->apiService;
    }

    public function requestRepository(): LeaveRequestRepositoryInterface
    {
        return $this->requestRepository;
    }

    public function employeeRepository(): EmployeeRepositoryInterface
    {
        return $this->employeeRepository;
    }
}
