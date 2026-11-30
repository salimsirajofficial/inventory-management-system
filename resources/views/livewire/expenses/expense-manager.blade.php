<div class="py-4 sm:py-6">
    <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 space-y-5">

        {{-- 1. Header Bar --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-white p-4 sm:p-5 rounded-2xl border border-gray-100 shadow-2xs">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-gray-900">
                    Operating Expenses
                </h1>
                <p class="text-xs sm:text-sm text-gray-500 mt-0.5">
                    Record shop/house rent, staff salaries, transportation, and utilities. Automatically deducted in Profit &amp; Loss.
                </p>
            </div>

            <div class="flex items-center gap-2 self-start sm:self-auto">
                <button
                    type="button"
                    wire:click="exportCsv"
                    class="h-10 inline-flex items-center gap-1.5 px-3 rounded-xl bg-gray-50 hover:bg-gray-100 border border-gray-200 text-gray-700 font-bold text-xs shadow-2xs transition-all active:scale-95"
                >
                    <x-heroicon-o-arrow-down-tray class="w-4 h-4 text-gray-500" />
                    <span class="hidden sm:inline">Export CSV</span>
                </button>

                <button
                    type="button"
                    wire:click="openCreate"
                    class="h-10 inline-flex items-center gap-1.5 px-4 rounded-xl bg-brand hover:bg-brand-700 text-white font-bold text-xs sm:text-sm shadow-sm transition-all active:scale-95"
                >
                    <x-heroicon-o-plus class="w-4 h-4" />
                    <span>Record Expense</span>
                </button>
            </div>
        </div>

        {{-- 2. KPI Summary Cards --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <div class="bg-white p-4 rounded-2xl border border-gray-100 shadow-2xs">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Total Expenses</span>
                    <div class="w-8 h-8 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
                        <x-heroicon-o-banknotes class="w-4 h-4" />
                    </div>
                </div>
                <div class="text-lg sm:text-2xl font-black font-mono text-gray-900 mt-2">@money($stats['total'])</div>
                <div class="text-[11px] text-gray-400 mt-0.5">{{ $stats['count'] }} {{ Str::plural('record', $stats['count']) }} in period</div>
            </div>

            <div class="bg-white p-4 rounded-2xl border border-gray-100 shadow-2xs">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Rent &amp; Utilities</span>
                    <div class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                        <x-heroicon-o-home-modern class="w-4 h-4" />
                    </div>
                </div>
                <div class="text-lg sm:text-2xl font-black font-mono text-gray-900 mt-2">@money($stats['rent_utilities'])</div>
                <div class="text-[11px] text-gray-400 mt-0.5">Shop, house &amp; bills</div>
            </div>

            <div class="bg-white p-4 rounded-2xl border border-gray-100 shadow-2xs">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Staff Salaries</span>
                    <div class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                        <x-heroicon-o-users class="w-4 h-4" />
                    </div>
                </div>
                <div class="text-lg sm:text-2xl font-black font-mono text-gray-900 mt-2">@money($stats['salaries'])</div>
                <div class="text-[11px] text-gray-400 mt-0.5">Wages &amp; allowances</div>
            </div>

            <div class="bg-white p-4 rounded-2xl border border-gray-100 shadow-2xs">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Transport &amp; Other</span>
                    <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                        <x-heroicon-o-truck class="w-4 h-4" />
                    </div>
                </div>
                <div class="text-lg sm:text-2xl font-black font-mono text-gray-900 mt-2">@money($stats['transport_other'])</div>
                <div class="text-[11px] text-gray-400 mt-0.5">Delivery, supplies &amp; misc</div>
            </div>
        </div>

        {{-- 3. Filters & Search --}}
        <div class="bg-white p-4 rounded-2xl border border-gray-100 shadow-2xs space-y-3">
            {{-- Period Pills + Custom Dates --}}
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-gray-400 mr-1">Period:</span>
                @foreach([
                    'all' => 'All Time',
                    'today' => 'Today',
                    'yesterday' => 'Yesterday',
                    'this_week' => 'This Week',
                    'this_month' => 'This Month',
                ] as $key => $label)
                    <button
                        type="button"
                        wire:click="setDatePeriod('{{ $key }}')"
                        class="px-3 py-1.5 rounded-full text-xs font-bold transition-all {{ $datePeriod === $key ? 'bg-brand text-white shadow-xs' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}"
                    >
                        {{ $label }}
                    </button>
                @endforeach

                <div class="flex items-center gap-1.5 ml-auto">
                    <input
                        type="date"
                        wire:model.live="startDate"
                        class="h-8 px-2.5 text-xs border border-gray-200 rounded-lg bg-gray-50 focus:ring-2 focus:ring-brand focus:border-brand"
                        aria-label="Start Date"
                    />
                    <span class="text-xs text-gray-400">to</span>
                    <input
                        type="date"
                        wire:model.live="endDate"
                        class="h-8 px-2.5 text-xs border border-gray-200 rounded-lg bg-gray-50 focus:ring-2 focus:ring-brand focus:border-brand"
                        aria-label="End Date"
                    />
                </div>
            </div>

            {{-- Search + Category + Payment Method --}}
            <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5">
                <div class="sm:col-span-6 relative">
                    <x-heroicon-o-magnifying-glass class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Search by payee, notes, code, or receipt ref..."
                        class="w-full h-10 pl-9 pr-3 text-xs sm:text-sm border border-gray-200 rounded-xl bg-gray-50 focus:bg-white focus:ring-2 focus:ring-brand focus:border-brand"
                    />
                </div>

                <div class="sm:col-span-3">
                    <select
                        wire:model.live="categoryFilter"
                        class="w-full h-10 px-3 text-xs sm:text-sm border border-gray-200 rounded-xl bg-gray-50 focus:bg-white focus:ring-2 focus:ring-brand focus:border-brand"
                    >
                        <option value="">All Expense Categories</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-3">
                    <select
                        wire:model.live="paymentFilter"
                        class="w-full h-10 px-3 text-xs sm:text-sm border border-gray-200 rounded-xl bg-gray-50 focus:bg-white focus:ring-2 focus:ring-brand focus:border-brand"
                    >
                        <option value="">All Payment Methods</option>
                        <option value="cash">Cash</option>
                        <option value="transfer">Bank Transfer</option>
                    </select>
                </div>
            </div>
        </div>

        {{-- 4. Expense List: Desktop Table --}}
        <div class="hidden md:block bg-white rounded-2xl border border-gray-100 shadow-2xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-100">
                    <thead class="bg-gray-50/70">
                        <tr>
                            <th class="px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-gray-500">Date &amp; Code</th>
                            <th class="px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-gray-500">Category</th>
                            <th class="px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-gray-500">Paid To / Notes</th>
                            <th class="px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-gray-500">Method</th>
                            <th class="px-4 py-3 text-right text-[11px] font-bold uppercase tracking-wider text-gray-500">Amount</th>
                            <th class="px-4 py-3 text-right text-[11px] font-bold uppercase tracking-wider text-gray-500">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($expenses as $expense)
                            <tr class="hover:bg-gray-50/60 transition-colors">
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <div class="text-xs font-bold text-gray-900">{{ $expense->transaction_date->format('M d, Y') }}</div>
                                    <div class="text-[11px] font-mono text-gray-400">{{ $expense->code }}</div>
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-800">
                                        {{ $expense->category?->name ?? 'Expense' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="text-xs font-semibold text-gray-900">
                                        {{ $expense->payee ?: ($expense->staff?->name ?: '—') }}
                                    </div>
                                    @if($expense->description)
                                        <div class="text-xs text-gray-500 truncate max-w-xs">{{ $expense->description }}</div>
                                    @endif
                                    @if($expense->external_reference)
                                        <div class="text-[10px] font-mono text-gray-400">Ref: {{ $expense->external_reference }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    @if(($expense->payment_method ?? 'cash') === 'transfer')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-indigo-50 text-indigo-700">Transfer</span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-emerald-50 text-emerald-700">Cash</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap text-right font-mono text-sm font-black text-rose-600">
                                    -@money($expense->amount)
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap text-right">
                                    <div class="inline-flex items-center gap-1">
                                        <button
                                            type="button"
                                            wire:click="openEdit({{ $expense->id }})"
                                            class="p-1.5 rounded-lg text-gray-500 hover:text-amber-600 hover:bg-amber-50 transition-colors"
                                            title="Edit Expense"
                                        >
                                            <x-heroicon-o-pencil-square class="w-4 h-4" />
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="deleteExpense({{ $expense->id }})"
                                            wire:confirm="Delete this expense record ({{ $expense->code }})?"
                                            class="p-1.5 rounded-lg text-gray-500 hover:text-red-600 hover:bg-red-50 transition-colors"
                                            title="Delete Expense"
                                        >
                                            <x-heroicon-o-trash class="w-4 h-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-12 text-center">
                                    <div class="text-sm font-semibold text-gray-500">No operating expenses recorded for this period.</div>
                                    <p class="text-xs text-gray-400 mt-1">Click "Record Expense" to add rent, staff salaries, or transport costs.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($expenses->hasPages())
                <div class="px-4 py-3 border-t border-gray-100">
                    {{ $expenses->links() }}
                </div>
            @endif
        </div>

        {{-- 5. Expense List: Mobile Cards --}}
        <div class="md:hidden space-y-3">
            @forelse($expenses as $expense)
                <div class="bg-white p-4 rounded-2xl border border-gray-100 shadow-2xs space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-800">
                                {{ $expense->category?->name ?? 'Expense' }}
                            </span>
                            <div class="text-xs text-gray-400 font-mono mt-1">
                                {{ $expense->transaction_date->format('M d, Y') }} · {{ $expense->code }}
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="text-base font-black font-mono text-rose-600">-@money($expense->amount)</div>
                            <span class="inline-block text-[10px] font-bold uppercase px-1.5 py-0.5 rounded {{ ($expense->payment_method ?? 'cash') === 'transfer' ? 'bg-indigo-50 text-indigo-700' : 'bg-emerald-50 text-emerald-700' }}">
                                {{ $expense->payment_method ?? 'cash' }}
                            </span>
                        </div>
                    </div>

                    @if($expense->payee || $expense->staff || $expense->description)
                        <div class="text-xs text-gray-600 border-t border-gray-50 pt-2">
                            @if($expense->payee || $expense->staff)
                                <div class="font-semibold text-gray-800">Paid to: {{ $expense->payee ?: $expense->staff?->name }}</div>
                            @endif
                            @if($expense->description)
                                <div class="text-gray-500 mt-0.5">{{ $expense->description }}</div>
                            @endif
                        </div>
                    @endif

                    <div class="flex items-center justify-end gap-2 pt-1 border-t border-gray-50">
                        <button
                            type="button"
                            wire:click="openEdit({{ $expense->id }})"
                            class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-amber-50 text-amber-700"
                        >
                            Edit
                        </button>
                        <button
                            type="button"
                            wire:click="deleteExpense({{ $expense->id }})"
                            wire:confirm="Delete this expense record?"
                            class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-rose-50 text-rose-700"
                        >
                            Delete
                        </button>
                    </div>
                </div>
            @empty
                <div class="bg-white p-8 rounded-2xl border border-gray-100 text-center">
                    <div class="text-sm font-semibold text-gray-500">No expenses found.</div>
                    <button type="button" wire:click="openCreate" class="mt-3 px-4 py-2 rounded-xl bg-brand text-white text-xs font-bold">
                        + Record First Expense
                    </button>
                </div>
            @endforelse

            @if($expenses->hasPages())
                <div class="pt-2">
                    {{ $expenses->links() }}
                </div>
            @endif
        </div>
    </div>

    {{-- 6. Record / Edit Expense Modal --}}
    @if($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs">
            <div class="bg-white rounded-2xl max-w-lg w-full p-5 sm:p-6 shadow-2xl border border-gray-100 max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                    <div>
                        <h3 class="text-base sm:text-lg font-bold text-gray-900">
                            {{ $isEditing ? 'Edit Expense' : 'Record Operating Expense' }}
                        </h3>
                        <p class="text-xs text-gray-500">Rent, staff salary, transportation, or bills.</p>
                    </div>
                    <button type="button" wire:click="closeModal" class="p-1.5 rounded-lg text-gray-400 hover:text-gray-700 hover:bg-gray-100">
                        <x-heroicon-o-x-mark class="w-5 h-5" />
                    </button>
                </div>

                <form wire:submit="save" class="mt-4 space-y-4">
                    {{-- Clean Expense Category Grid + Quick Add --}}
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block text-xs font-bold text-gray-700">Expense Category</label>
                            <div class="flex items-center gap-3">
                                <button
                                    type="button"
                                    wire:click="$toggle('manageCategories')"
                                    class="text-[11px] font-bold {{ $manageCategories ? 'text-rose-600' : 'text-gray-500 hover:text-gray-800' }} hover:underline"
                                >
                                    {{ $manageCategories ? 'Done' : 'Remove' }}
                                </button>
                                <button
                                    type="button"
                                    wire:click="$toggle('showNewCategoryInput')"
                                    class="text-[11px] font-bold text-brand hover:underline"
                                >
                                    {{ $showNewCategoryInput ? 'Cancel' : '+ New Category' }}
                                </button>
                            </div>
                        </div>

                        @if($showNewCategoryInput)
                            <div class="flex items-center gap-2 mb-2.5">
                                <input
                                    type="text"
                                    wire:model="newCategoryName"
                                    placeholder="e.g. Security Guard, Generator Fuel..."
                                    class="flex-1 h-9 px-3 rounded-xl border border-gray-200 text-xs focus:ring-2 focus:ring-brand focus:border-brand"
                                />
                                <button
                                    type="button"
                                    wire:click="createQuickCategory"
                                    class="h-9 px-3 rounded-xl bg-brand text-white text-xs font-bold hover:bg-brand-700"
                                >
                                    Add
                                </button>
                            </div>
                            @error('newCategoryName') <p class="text-xs text-red-600 mb-2">{{ $message }}</p> @enderror
                        @endif

                        <div class="grid grid-cols-2 gap-1.5">
                            @foreach($categories as $cat)
                                @php $isOther = str_contains(strtolower($cat->name), 'other'); @endphp
                                <div class="relative flex items-center">
                                    <button
                                        type="button"
                                        wire:click="$set('finance_category_id', {{ $cat->id }})"
                                        class="w-full px-3 py-2 rounded-xl text-xs font-semibold border text-left truncate transition-all {{ $manageCategories && !$isOther ? 'pr-8' : '' }} {{ (int) $finance_category_id === $cat->id ? 'bg-brand text-white border-brand shadow-xs' : ($isOther ? 'bg-amber-50/60 text-amber-900 border-dashed border-amber-300 hover:bg-amber-50' : 'bg-gray-50 text-gray-700 border-gray-200 hover:bg-gray-100') }}"
                                        title="{{ $cat->name }}"
                                    >
                                        {{ $cat->name }}
                                    </button>
                                    @if($manageCategories && !$isOther)
                                        <button
                                            type="button"
                                            wire:click="deleteCategory({{ $cat->id }})"
                                            wire:confirm="Delete category '{{ $cat->name }}'?"
                                            class="absolute right-1.5 p-1 rounded-lg bg-rose-100 text-rose-600 hover:bg-rose-600 hover:text-white transition-colors"
                                            title="Delete {{ $cat->name }}"
                                        >
                                            <x-heroicon-o-x-mark class="w-3.5 h-3.5" />
                                        </button>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                        @error('finance_category_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    {{-- Custom / Other Expense Name (shown when "Other Operating Expenses" is selected) --}}
                    @if($this->isOtherCategory)
                        <div class="p-3 rounded-xl bg-amber-50/70 border border-amber-200">
                            <label class="block text-xs font-bold text-amber-900 mb-1">
                                Specify Other Expense (What is it for?)
                            </label>
                            <input
                                type="text"
                                wire:model="customExpenseName"
                                placeholder="e.g. Security Guard Fee, Shop Repair, Cleaning..."
                                class="w-full h-10 px-3 rounded-xl border border-amber-300 bg-white text-sm focus:ring-2 focus:ring-brand focus:border-brand"
                            />
                            @error('customExpenseName') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    @endif

                    {{-- Amount & Date --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Amount (ETB)</label>
                            <input
                                type="number"
                                step="0.01"
                                min="0.01"
                                wire:model="amount"
                                placeholder="0.00"
                                class="w-full h-10 px-3 rounded-xl border border-gray-200 text-sm font-mono font-bold focus:ring-2 focus:ring-brand focus:border-brand"
                                required
                            />
                            @error('amount') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Expense Date</label>
                            <input
                                type="date"
                                wire:model="transaction_date"
                                class="w-full h-10 px-3 rounded-xl border border-gray-200 text-sm focus:ring-2 focus:ring-brand focus:border-brand"
                                required
                            />
                            @error('transaction_date') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    {{-- Payment Method --}}
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1.5">Payment Method</label>
                        <div class="grid grid-cols-2 gap-2">
                            <button
                                type="button"
                                wire:click="$set('payment_method', 'cash')"
                                class="h-10 rounded-xl border text-xs font-bold transition-all {{ $payment_method === 'cash' ? 'bg-emerald-50 border-emerald-500 text-emerald-800' : 'bg-gray-50 border-gray-200 text-gray-600' }}"
                            >
                                Cash
                            </button>
                            <button
                                type="button"
                                wire:click="$set('payment_method', 'transfer')"
                                class="h-10 rounded-xl border text-xs font-bold transition-all {{ $payment_method === 'transfer' ? 'bg-indigo-50 border-indigo-500 text-indigo-800' : 'bg-gray-50 border-gray-200 text-gray-600' }}"
                            >
                                Bank Transfer
                            </button>
                        </div>
                    </div>

                    {{-- Payee & Optional Staff Link --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Paid To / Payee (Optional)</label>
                            <input
                                type="text"
                                wire:model="payee"
                                placeholder="e.g. Landlord, Driver, Staff"
                                class="w-full h-10 px-3 rounded-xl border border-gray-200 text-sm focus:ring-2 focus:ring-brand focus:border-brand"
                            />
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Staff Member (For Salaries)</label>
                            <select
                                wire:model.live="staff_id"
                                class="w-full h-10 px-3 rounded-xl border border-gray-200 text-sm focus:ring-2 focus:ring-brand focus:border-brand"
                            >
                                <option value="">— Not linked to staff —</option>
                                @foreach($staffList as $u)
                                    <option value="{{ $u->id }}">{{ $u->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    {{-- Notes & Reference --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Receipt / Ref # (Optional)</label>
                            <input
                                type="text"
                                wire:model="external_reference"
                                placeholder="e.g. REC-2026-11"
                                class="w-full h-10 px-3 rounded-xl border border-gray-200 text-sm focus:ring-2 focus:ring-brand focus:border-brand"
                            />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Notes (Optional)</label>
                            <input
                                type="text"
                                wire:model="description"
                                placeholder="e.g. November shop rent"
                                class="w-full h-10 px-3 rounded-xl border border-gray-200 text-sm focus:ring-2 focus:ring-brand focus:border-brand"
                            />
                        </div>
                    </div>

                    <div class="rounded-xl bg-slate-50 border border-slate-200/80 px-3 py-2 text-[11px] text-slate-600 flex items-start gap-2">
                        <x-heroicon-o-information-circle class="w-4 h-4 text-brand shrink-0 mt-0.5" />
                        <span>Saving this expense immediately updates your <strong>Dashboard Net Profit</strong>, <strong>Cash Flow</strong>, and <strong>Profit &amp; Loss Report</strong> without changing product stock.</span>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-gray-100">
                        <button
                            type="button"
                            wire:click="closeModal"
                            class="px-4 py-2 rounded-xl border border-gray-200 text-xs font-bold text-gray-700 hover:bg-gray-50"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            class="px-5 py-2 rounded-xl bg-brand hover:bg-brand-700 text-white text-xs font-bold shadow-sm"
                        >
                            {{ $isEditing ? 'Save Changes' : 'Save Expense' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
