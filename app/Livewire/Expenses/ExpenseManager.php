<?php

namespace App\Livewire\Expenses;

use App\DTOs\FinanceTransactionData;
use App\Enums\FinanceCategoryType;
use App\Exceptions\FinanceCategoryException;
use App\Exceptions\FinanceTransactionException;
use App\Models\FinanceCategory;
use App\Models\FinanceTransaction;
use App\Models\User;
use App\Services\FinanceCategoryService;
use App\Services\FinanceTransactionService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExpenseManager extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: 'this_month')]
    public string $datePeriod = 'this_month';

    #[Url(except: '')]
    public string $startDate = '';

    #[Url(except: '')]
    public string $endDate = '';

    #[Url(except: '')]
    public string $categoryFilter = '';

    #[Url(except: '')]
    public string $paymentFilter = '';

    // Form Modal State
    public bool $showModal = false;
    public bool $isEditing = false;
    public ?int $editingId = null;

    public string $transaction_date = '';
    public ?int $finance_category_id = null;
    public $amount = '';
    public string $payment_method = 'cash';
    public string $payee = '';
    public ?int $staff_id = null;
    public string $description = '';
    public string $external_reference = '';
    public string $customExpenseName = '';
    public bool $showNewCategoryInput = false;
    public string $newCategoryName = '';
    public bool $manageCategories = false;

    protected array $excludedCategories = ['Product Purchases', 'Pembelian Stok'];

    public function mount(): void
    {
        abort_unless(Auth::user()?->isAdmin(), 403);
        $this->transaction_date = now()->format('Y-m-d');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function updatedPaymentFilter(): void
    {
        $this->resetPage();
    }

    public function setDatePeriod(string $period): void
    {
        $this->datePeriod = $period;
        if ($period !== 'custom') {
            $this->startDate = '';
            $this->endDate = '';
        }
        $this->resetPage();
    }

    public function updatedStartDate(): void
    {
        if ($this->startDate) {
            $this->datePeriod = 'custom';
        }
        $this->resetPage();
    }

    public function updatedEndDate(): void
    {
        if ($this->endDate) {
            $this->datePeriod = 'custom';
        }
        $this->resetPage();
    }

    public function updatedStaffId($value): void
    {
        if ($value && empty(trim($this->payee))) {
            $staff = User::find($value);
            if ($staff) {
                $this->payee = $staff->name;
            }
        }
    }

    #[On('open-record-expense')]
    public function openCreate(?int $categoryId = null): void
    {
        abort_unless(Auth::user()?->isAdmin(), 403);

        $this->reset([
            'editingId', 'isEditing', 'amount', 'payee',
            'staff_id', 'description', 'external_reference',
            'customExpenseName', 'showNewCategoryInput', 'newCategoryName',
            'manageCategories',
        ]);
        $this->transaction_date = now()->format('Y-m-d');
        $this->payment_method = 'cash';

        if ($categoryId) {
            $this->finance_category_id = $categoryId;
        } else {
            $defaultCat = $this->getExpenseCategories()->first();
            $this->finance_category_id = $defaultCat?->id;
        }

        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        abort_unless(Auth::user()?->isAdmin(), 403);

        $expense = FinanceTransaction::with('category')->findOrFail($id);
        if ($expense->reference_type) {
            $this->dispatch('toast', message: 'System-generated purchase transactions cannot be edited here.', type: 'error');
            return;
        }

        $this->editingId = $expense->id;
        $this->isEditing = true;
        $this->transaction_date = $expense->transaction_date->format('Y-m-d');
        $this->finance_category_id = $expense->finance_category_id;
        $this->amount = (string) $expense->amount;
        $this->payment_method = $expense->payment_method ?? 'cash';
        $this->payee = $expense->payee ?? '';
        $this->staff_id = $expense->staff_id;
        $this->description = $expense->description ?? '';
        $this->external_reference = $expense->external_reference ?? '';

        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetErrorBag();
    }

    public function getIsOtherCategoryProperty(): bool
    {
        if (!$this->finance_category_id) {
            return false;
        }

        $name = FinanceCategory::where('id', $this->finance_category_id)->value('name') ?? '';
        return str_contains(strtolower($name), 'other');
    }

    public function createQuickCategory(): void
    {
        abort_unless(Auth::user()?->isAdmin(), 403);

        $this->validate([
            'newCategoryName' => ['required', 'string', 'min:2', 'max:80'],
        ]);

        $name = trim($this->newCategoryName);
        $category = FinanceCategory::firstOrCreate(
            ['slug' => Str::slug($name)],
            [
                'name' => $name,
                'type' => FinanceCategoryType::Expense,
                'description' => 'Custom shop operating expense category.',
            ]
        );

        $this->finance_category_id = $category->id;
        $this->newCategoryName = '';
        $this->showNewCategoryInput = false;
        $this->dispatch('toast', message: "Category '{$category->name}' added.", type: 'success');
    }

    public function deleteCategory(int $categoryId, FinanceCategoryService $service): void
    {
        abort_unless(Auth::user()?->isAdmin(), 403);

        $category = FinanceCategory::findOrFail($categoryId);
        if (str_contains(strtolower($category->name), 'other operating')) {
            $this->dispatch('toast', message: 'Default "Other Operating Expenses" category cannot be deleted.', type: 'error');
            return;
        }

        try {
            $name = $category->name;
            $service->deleteCategory($category);

            if ((int) $this->finance_category_id === $categoryId) {
                $this->finance_category_id = $this->getExpenseCategories()->first()?->id;
            }

            $this->dispatch('toast', message: "Category '{$name}' deleted.", type: 'success');
        } catch (FinanceCategoryException $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'error');
        }
    }

    public function save(FinanceTransactionService $service): void
    {
        abort_unless(Auth::user()?->isAdmin(), 403);

        $rules = [
            'transaction_date' => ['required', 'date'],
            'finance_category_id' => ['required', 'exists:finance_categories,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', 'in:cash,transfer'],
            'payee' => ['nullable', 'string', 'max:150'],
            'staff_id' => ['nullable', 'exists:users,id'],
            'description' => ['nullable', 'string', 'max:1000'],
            'external_reference' => ['nullable', 'string', 'max:255'],
        ];

        if ($this->isOtherCategory && !$this->isEditing) {
            $rules['customExpenseName'] = ['required', 'string', 'min:2', 'max:150'];
        } else {
            $rules['customExpenseName'] = ['nullable', 'string', 'max:150'];
        }

        $validated = $this->validate($rules);

        if ($this->isOtherCategory && trim($this->customExpenseName) !== '') {
            $customLabel = trim($this->customExpenseName);
            $notes = trim($validated['description'] ?? '');
            $validated['description'] = $notes !== '' ? "{$customLabel} — {$notes}" : $customLabel;
        }

        $validated['created_by'] = Auth::id();
        $data = FinanceTransactionData::fromArray($validated);

        try {
            if ($this->isEditing && $this->editingId) {
                $transaction = FinanceTransaction::findOrFail($this->editingId);
                $service->updateTransaction($transaction, $data);
                $message = 'Expense updated successfully.';
            } else {
                $service->createTransaction($data);
                $message = 'Expense recorded successfully.';
            }

            $this->showModal = false;
            $this->dispatch('toast', message: $message, type: 'success');
        } catch (FinanceTransactionException $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'error');
        }
    }

    public function deleteExpense(int $id, FinanceTransactionService $service): void
    {
        abort_unless(Auth::user()?->isAdmin(), 403);

        try {
            $transaction = FinanceTransaction::findOrFail($id);
            $service->deleteTransaction($transaction);
            $this->dispatch('toast', message: 'Expense deleted.', type: 'success');
        } catch (FinanceTransactionException $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'error');
        }
    }

    public function exportCsv(): StreamedResponse
    {
        abort_unless(Auth::user()?->isAdmin(), 403);

        $expenses = $this->buildBaseQuery()->orderByDesc('transaction_date')->orderByDesc('id')->get();
        $fileName = 'operating_expenses_' . now()->format('Y_m_d_His') . '.csv';

        return response()->streamDownload(function () use ($expenses) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Code', 'Date', 'Category', 'Paid To / Payee', 'Method', 'Amount (ETB)', 'Reference', 'Notes', 'Recorded By']);

            foreach ($expenses as $exp) {
                fputcsv($handle, [
                    $exp->code,
                    $exp->transaction_date->format('Y-m-d'),
                    $exp->category?->name ?? '-',
                    $exp->payee ?? ($exp->staff?->name ?? '-'),
                    ucfirst($exp->payment_method ?? 'cash'),
                    number_format((float) $exp->amount, 2, '.', ''),
                    $exp->external_reference ?? '-',
                    $exp->description ?? '-',
                    $exp->creator?->name ?? '-',
                ]);
            }
            fclose($handle);
        }, $fileName, ['Content-Type' => 'text/csv']);
    }

    private function resolveDateRange(): ?array
    {
        $now = Carbon::now();
        return match ($this->datePeriod) {
            'today' => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
            'yesterday' => [$now->copy()->subDay()->startOfDay(), $now->copy()->subDay()->endOfDay()],
            'this_week' => [$now->copy()->startOfWeek(), $now->copy()->endOfWeek()],
            'this_month' => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
            'custom' => $this->startDate || $this->endDate ? [
                $this->startDate ? Carbon::parse($this->startDate)->startOfDay() : Carbon::minValue(),
                $this->endDate ? Carbon::parse($this->endDate)->endOfDay() : Carbon::maxValue(),
            ] : null,
            default => null,
        };
    }

    private function buildBaseQuery()
    {
        $query = FinanceTransaction::query()
            ->with(['category', 'creator', 'staff'])
            ->whereHas('category', function ($q) {
                $q->where('type', FinanceCategoryType::Expense)
                    ->whereNotIn('name', $this->excludedCategories);
            });

        if ($range = $this->resolveDateRange()) {
            $query->whereBetween('transaction_date', [$range[0]->toDateString(), $range[1]->toDateString()]);
        }

        if ($this->categoryFilter !== '') {
            $query->where('finance_category_id', (int) $this->categoryFilter);
        }

        if ($this->paymentFilter !== '') {
            $query->where('payment_method', $this->paymentFilter);
        }

        if (trim($this->search) !== '') {
            $term = '%' . trim($this->search) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('code', 'like', $term)
                    ->orWhere('payee', 'like', $term)
                    ->orWhere('description', 'like', $term)
                    ->orWhere('external_reference', 'like', $term);
            });
        }

        return $query;
    }

    private function getExpenseCategories()
    {
        return FinanceCategory::where('type', FinanceCategoryType::Expense)
            ->whereNotIn('name', $this->excludedCategories)
            ->orderBy('name')
            ->get()
            ->sortBy(fn ($cat) => str_contains(strtolower($cat->name), 'other') ? 1 : 0)
            ->values();
    }

    public function render()
    {
        $categories = $this->getExpenseCategories();
        $staffList = User::orderBy('name')->get(['id', 'name', 'role']);

        // KPI Totals for selected period (ignoring category/search filter so cards summarize the period)
        $kpiQuery = FinanceTransaction::query()
            ->with('category')
            ->whereHas('category', function ($q) {
                $q->where('type', FinanceCategoryType::Expense)
                    ->whereNotIn('name', $this->excludedCategories);
            });

        if ($range = $this->resolveDateRange()) {
            $kpiQuery->whereBetween('transaction_date', [$range[0]->toDateString(), $range[1]->toDateString()]);
        }

        $allPeriodExpenses = $kpiQuery->get();
        $totalExpenses = (float) $allPeriodExpenses->sum('amount');
        $rentAndUtilities = (float) $allPeriodExpenses->filter(function ($t) {
            $name = strtolower($t->category?->name ?? '');
            return str_contains($name, 'rent') || str_contains($name, 'utilit') || str_contains($name, 'sewa') || str_contains($name, 'listrik');
        })->sum('amount');
        $staffSalaries = (float) $allPeriodExpenses->filter(function ($t) {
            $name = strtolower($t->category?->name ?? '');
            return str_contains($name, 'salar') || str_contains($name, 'wage') || str_contains($name, 'gaji');
        })->sum('amount');
        $transportAndOther = max(0, $totalExpenses - $rentAndUtilities - $staffSalaries);

        $expenses = $this->buildBaseQuery()
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate(12);

        return view('livewire.expenses.expense-manager', [
            'expenses' => $expenses,
            'categories' => $categories,
            'staffList' => $staffList,
            'stats' => [
                'total' => $totalExpenses,
                'count' => $allPeriodExpenses->count(),
                'rent_utilities' => $rentAndUtilities,
                'salaries' => $staffSalaries,
                'transport_other' => $transportAndOther,
            ],
        ]);
    }
}
