<?php

namespace Tests\Feature;

use App\Enums\FinanceCategoryType;
use App\Enums\UserRole;
use App\Livewire\Expenses\ExpenseManager;
use App\Models\FinanceCategory;
use App\Models\FinanceTransaction;
use App\Models\User;
use App\Services\DashboardStatsService;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ExpenseManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $staff;
    protected FinanceCategory $rentCat;
    protected FinanceCategory $salaryCat;
    protected FinanceCategory $transportCat;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'username' => 'admin_exp',
            'role' => UserRole::ADMIN,
        ]);

        $this->staff = User::factory()->create([
            'username' => 'staff_exp',
            'name' => 'Nahom Girma',
            'role' => UserRole::STAFF,
        ]);

        $this->rentCat = FinanceCategory::create([
            'name' => 'Shop & House Rent',
            'slug' => 'shop-house-rent',
            'type' => FinanceCategoryType::Expense,
        ]);

        $this->salaryCat = FinanceCategory::create([
            'name' => 'Staff Salaries & Wages',
            'slug' => 'staff-salaries-wages',
            'type' => FinanceCategoryType::Expense,
        ]);

        $this->transportCat = FinanceCategory::create([
            'name' => 'Transportation & Delivery',
            'slug' => 'transportation-delivery',
            'type' => FinanceCategoryType::Expense,
        ]);
    }

    public function test_staff_cannot_access_expenses_page(): void
    {
        $this->actingAs($this->staff)
            ->get(route('expenses.index'))
            ->assertForbidden();
    }

    public function test_admin_can_record_rent_salary_and_transport_and_they_connect_to_pnl_and_dashboard(): void
    {
        $this->actingAs($this->admin);

        $this->get(route('expenses.index'))
            ->assertOk()
            ->assertSee('Operating Expenses');

        // 1. Record Shop & House Rent (Cash)
        Livewire::test(ExpenseManager::class)
            ->call('openCreate')
            ->set('finance_category_id', $this->rentCat->id)
            ->set('amount', 15000)
            ->set('payment_method', 'cash')
            ->set('payee', 'Ato Abebe (Landlord)')
            ->set('description', 'November shop & house rent')
            ->set('transaction_date', now()->format('Y-m-d'))
            ->call('save')
            ->assertHasNoErrors();

        // 2. Record Staff Salary (Bank Transfer, linked to staff user)
        Livewire::test(ExpenseManager::class)
            ->call('openCreate')
            ->set('finance_category_id', $this->salaryCat->id)
            ->set('amount', 8000)
            ->set('payment_method', 'transfer')
            ->set('staff_id', $this->staff->id)
            ->set('description', 'Monthly salary')
            ->set('transaction_date', now()->format('Y-m-d'))
            ->call('save')
            ->assertHasNoErrors();

        // 3. Record Transportation (Cash)
        Livewire::test(ExpenseManager::class)
            ->call('openCreate')
            ->set('finance_category_id', $this->transportCat->id)
            ->set('amount', 1200)
            ->set('payment_method', 'cash')
            ->set('payee', 'Bole Delivery')
            ->set('transaction_date', now()->format('Y-m-d'))
            ->call('save')
            ->assertHasNoErrors();

        $this->assertEquals(3, FinanceTransaction::count());

        // Verify Profit & Loss connects all 3 operating expenses
        /** @var ReportService $reportService */
        $reportService = app(ReportService::class);
        $pnl = $reportService->getProfitAndLoss(now()->startOfMonth(), now()->endOfMonth());

        $this->assertEquals(24200.00, $pnl['operating_expenses']);
        $this->assertEquals(-24200.00, $pnl['estimated_net_profit']);
        $this->assertCount(3, $pnl['expenses_by_category']);

        // Verify Dashboard CashFlowStats immediately reflects the expenses (cache invalidated)
        /** @var DashboardStatsService $dashService */
        $dashService = app(DashboardStatsService::class);
        $cashFlow = $dashService->getCashFlowStats(now()->startOfMonth(), now()->endOfMonth(), 'this_month');

        $this->assertEquals(24200.00, $cashFlow['operating_expense']);
        $this->assertEquals(-24200.00, $cashFlow['net_cash_flow']);
    }

    public function test_admin_can_edit_and_delete_manual_expense(): void
    {
        $this->actingAs($this->admin);

        $tx = FinanceTransaction::create([
            'code' => 'FIN-TEST-001',
            'transaction_date' => now()->format('Y-m-d'),
            'finance_category_id' => $this->transportCat->id,
            'amount' => 500,
            'payee' => 'Taxi',
            'payment_method' => 'cash',
            'created_by' => $this->admin->id,
        ]);

        Livewire::test(ExpenseManager::class)
            ->call('openEdit', $tx->id)
            ->set('amount', 750)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertEquals(750.00, (float) $tx->fresh()->amount);

        Livewire::test(ExpenseManager::class)
            ->call('deleteExpense', $tx->id);

        $this->assertDatabaseMissing('finance_transactions', ['id' => $tx->id]);
    }
}
