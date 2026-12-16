<div class="current-month {{ $isEditing ? 'current-month-editing' : '' }}">
    <!-- Page controls and a separate, full-width summary -->
    <header class="economy-overview">
        <div class="economy-overview-heading">
            <div class="economy-overview-title">
                <h1>{{ __('Current month') }}</h1>
                <p>{{ __('Track and manage your household finances.') }}</p>
            </div>

            <!-- View/Edit Toggle Button -->
            <button wire:click="toggleEditMode" wire:loading.attr="disabled" wire:target="toggleEditMode" class="btn economy-edit-toggle {{ $isEditing ? 'btn-success' : 'btn-primary' }}">
                @if($isEditing)
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                    {{ __('Finish Editing') }}
                @else
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                    {{ __('Edit Mode') }}
                @endif
            </button>
        </div>

        @include('livewire.economy.edit-errors')

        <!-- Summary Cards -->
        <div class="economy-summary-grid">
            <div class="summary-card">
                <p class="summary-label">{{ __('Income') }}</p>
                <h2 class="summary-value" style="color: var(--success);">{{ \App\Support\Money::format($this->totalIncome) }}</h2>
            </div>
            <div class="summary-card">
                <p class="summary-label">{{ __('Expenses') }}</p>
                <h2 class="summary-value" style="color: var(--danger);">{{ \App\Support\Money::format($this->totalExpenses) }}</h2>
            </div>
            <div class="summary-card">
                <p class="summary-label">{{ __('Remaining') }}</p>
                <h2 class="summary-value">{{ \App\Support\Money::format($this->remaining) }}</h2>
            </div>
            <div class="summary-card">
                <p class="summary-label">{{ __('Direct (25th)') }}</p>
                <h2 class="summary-value" style="color: var(--warning);">{{ \App\Support\Money::format($this->totalDirectExpenses) }}</h2>
            </div>
            <div class="summary-card">
                <p class="summary-label">{{ __('Delayed') }}</p>
                <h2 class="summary-value" style="color: var(--slate-500);">{{ \App\Support\Money::format($this->totalDelayedExpenses) }}</h2>
            </div>
            <div class="summary-card">
                <p class="summary-label">{{ __('Monthly Savings') }}</p>
                <h2 class="summary-value" style="color: var(--primary);">{{ \App\Support\Money::format($this->totalSavings) }}</h2>
            </div>
            @foreach($this->individualExpenseTotals as $individualExpenseTotal)
                <div class="summary-card">
                    <p class="summary-label">{{ $individualExpenseTotal['label'] }}</p>
                    <h2 class="summary-value" style="color: var(--danger);">{{ \App\Support\Money::format($individualExpenseTotal['amount']) }}</h2>
                </div>
            @endforeach
            @foreach($this->sharedExpenseTotals as $sharedExpenseTotal)
                <div class="summary-card">
                    <p class="summary-label">{{ $sharedExpenseTotal['label'] }}</p>
                    <h2 class="summary-value" style="color: var(--danger);">{{ \App\Support\Money::format($sharedExpenseTotal['amount']) }}</h2>
                </div>
            @endforeach
        </div>
    </header>

    <!-- Income, Savings, and Categories -->
    <div class="flex-cards economy-editor-cards" style="margin-bottom: var(--space-8);">

        <!-- Income Card -->
        <div class="card economy-income-card" style="flex: 1 1 400px;">
            <div class="card-header">
                <h3 style="font-weight: 900;">{{ __('Income') }}</h3>
                @if($isEditing)
                <button wire:click="addIncomeRow" class="eco-add-btn" title="{{ __('Add income') }}">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
                </button>
                @endif
            </div>
            <div class="eco-grid-table {{ $isEditing ? 'eco-edit-table' : 'view-mode' }}">
                <div class="eco-grid-header {{ $isEditing ? 'dashboard-edit-grid' : 'income-grid' }}">
                    @if($isEditing) 
                        <div></div> {{-- Drag handle space --}}
                        <div></div> {{-- Dot space --}}
                        <div style="font-size: 11px; text-transform: uppercase;">{{ __('Name') }}</div>
                        <div class="eco-edit-spacer"></div>
                        <div style="font-size: 11px; text-transform: uppercase;">{{ __('Recipient') }}</div>
                        <div style="font-size: 11px; text-transform: uppercase; text-align: right;">{{ __('Amount') }}</div>
                        <div></div> {{-- Delete space --}}
                    @else
                        <div></div>
                        <div>{{ __('Name') }}</div>
                        <div>{{ __('Recipient') }}</div>
                        <div style="text-align: right;">{{ __('Amount') }}</div>
                    @endif
                </div>
                <div class="eco-grid-body"
                    x-init="if (typeof Sortable !== 'undefined') new Sortable($el, {
                        handle: '.eco-drag-handle',
                        draggable: '.eco-grid-row',
                        animation: 150,
                        onEnd: (evt) => {
                            let ids = Array.from($el.querySelectorAll('[wire\\:key]')).map(el => el.getAttribute('wire:key').split('-')[1]);
                            $wire.reorder('income', ids);
                        }
                    })">
                    @forelse($this->incomes as $income)
                    <div class="eco-grid-row {{ $isEditing ? 'dashboard-edit-grid eco-edit-card income-edit-card' : 'income-grid' }}" wire:key="income-{{ $income->id }}" @if($isEditing) data-editor-label="{{ __('Income item') }}" @endif>
                        @if($isEditing)
                            <div class="eco-drag-handle eco-edit-handle" style="cursor: grab; color: var(--slate-300); display: flex; align-items: center; justify-content: center;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="5" r="1"/><circle cx="9" cy="12" r="1"/><circle cx="9" cy="19" r="1"/><circle cx="15" cy="5" r="1"/><circle cx="15" cy="12" r="1"/><circle cx="15" cy="19" r="1"/></svg>
                            </div>
                            <div class="eco-edit-status" style="width: 8px; height: 8px; border-radius: 50%; background: var(--success); justify-self: center;"></div>
                            <div class="eco-field edit-name">
                                <span class="mobile-label">{{ __('Name') }}</span>
                                <input type="text" maxlength="255" class="eco-inline-input" value="{{ $drafts['income.'.$income->id]['name'] ?? $income->name }}" placeholder="{{ __('Name') }}"
                                    aria-label="{{ __('Name') }}"
                                    wire:change="updateIncome({{ $income->id }}, 'name', $event.target.value)" style="width: 100%;">
                                @error('drafts.income.'.$income->id.'.name') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                            </div>
                            <div class="eco-edit-spacer"></div> {{-- Spacer for Alignment with Savings --}}
                            <div class="eco-field edit-recipient">
                                <span class="mobile-label">{{ __('Recipient') }}</span>
                                <select class="eco-inline-select" style="width: 100%;"
                                    aria-label="{{ __('Recipient') }}"
                                    wire:change="updateIncome({{ $income->id }}, 'recipient_id', $event.target.value)">
                                    <option value="" @if(!$income->recipient_id) selected @endif>{{ __('Recipient') }}</option>
                                    @foreach($this->users as $user)
                                        <option value="{{ $user->id }}" @if($income->recipient_id == $user->id) selected @endif>{{ $user->name }}</option>
                                    @endforeach
                                </select>
                                @error('drafts.income.'.$income->id.'.recipient_id') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                            </div>
                            <div class="eco-field edit-amount">
                                <span class="mobile-label">{{ __('Amount') }}</span>
                                <input type="text" inputmode="decimal" autocomplete="off" spellcheck="false" required class="eco-inline-input eco-inline-amount" value="{{ $drafts['income.'.$income->id]['amount'] ?? $income->amount }}" placeholder="0" style="width: 100%;"
                                    aria-label="{{ __('Amount') }}"
                                    wire:change="updateIncome({{ $income->id }}, 'amount', $event.target.value)">
                                @error('drafts.income.'.$income->id.'.amount') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                            </div>
                            <div class="eco-edit-delete" style="display: flex; justify-content: flex-end;">
                                <button wire:click="deleteIncome({{ $income->id }})" wire:confirm="{{ __('Delete this income row?') }}" class="eco-delete-btn">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>
                                </button>
                            </div>
                        @else
                            <div style="width: 8px; height: 8px; border-radius: 50%; background: var(--success); justify-self: center;" class="desktop-only"></div>
                            <div class="eco-mobile-stack">
                                <div class="eco-field">
                                    <span class="mobile-label">{{ __('Name') }}</span>
                                    <span style="font-weight: 700; padding: 6px 0;">{{ $income->name ?: '—' }}</span>
                                </div>
                                <div class="eco-field">
                                    <span class="mobile-label">{{ __('Recipient') }}</span>
                                    <span style="font-weight: 600; color: var(--text-muted); font-size: 13px;">
                                        {{ $this->users->find($income->recipient_id)?->name ?: '—' }}
                                    </span>
                                </div>
                            </div>
                            <div class="eco-field">
                                <span class="mobile-label">{{ __('Amount') }}</span>
                                <div style="text-align: right; font-weight: 900; font-family: var(--font-heading); color: var(--success);">
                                    {{ \App\Support\Money::format($income->amount) }} kr
                                </div>
                            </div>
                        @endif
                    </div>
                    @empty
                    <div style="text-align: center; color: var(--slate-400); padding: 20px; font-size: 13px;">{{ __('No income recorded.') }}</div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Monthly Savings Card -->
        <div class="card economy-savings-card" style="flex: 1 1 400px;">
            <div class="card-header">
                <h3 style="font-weight: 900;">{{ __('Monthly Savings') }}</h3>
                @if($isEditing)
                <button wire:click="addSavingRow" class="eco-add-btn" title="{{ __('Add saving') }}">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
                </button>
                @endif
            </div>
            <div class="eco-grid-table {{ $isEditing ? 'eco-edit-table' : 'view-mode' }}">
                <div class="eco-grid-header {{ $isEditing ? 'dashboard-edit-grid' : 'income-grid' }}">
                    @if($isEditing) 
                        <div></div> {{-- Drag handle space --}}
                        <div></div> {{-- Dot space --}}
                        <div style="font-size: 11px; text-transform: uppercase;">{{ __('Purpose') }}</div>
                        <div style="font-size: 11px; text-transform: uppercase;">{{ __('Bank/App') }}</div>
                        <div style="font-size: 11px; text-transform: uppercase;">{{ __('Saver') }}</div>
                        <div style="font-size: 11px; text-transform: uppercase; text-align: right;">{{ __('Amount') }}</div>
                        <div></div> {{-- Delete space --}}
                    @else
                        <div></div>
                        <div>{{ __('Purpose') }}</div>
                        <div>{{ __('Bank/Saver') }}</div>
                        <div style="text-align: right;">{{ __('Amount') }}</div>
                    @endif
                </div>
                <div class="eco-grid-body"
                    x-init="if (typeof Sortable !== 'undefined') new Sortable($el, {
                        handle: '.eco-drag-handle',
                        draggable: '.eco-grid-row',
                        animation: 150,
                        onEnd: (evt) => {
                            let ids = Array.from($el.querySelectorAll('[wire\\:key]')).map(el => el.getAttribute('wire:key').split('-')[1]);
                            $wire.reorder('saving', ids);
                        }
                    })">
                    @forelse($this->savings as $saving)
                    <div class="eco-grid-row {{ $isEditing ? 'dashboard-edit-grid eco-edit-card monthly-saving-edit-card' : 'income-grid' }}" wire:key="saving-{{ $saving->id }}" @if($isEditing) data-editor-label="{{ __('Monthly saving') }}" @endif>
                        @if($isEditing)
                            <div class="eco-drag-handle eco-edit-handle" style="cursor: grab; color: var(--slate-300); display: flex; align-items: center; justify-content: center;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="5" r="1"/><circle cx="9" cy="12" r="1"/><circle cx="9" cy="19" r="1"/><circle cx="15" cy="5" r="1"/><circle cx="15" cy="12" r="1"/><circle cx="15" cy="19" r="1"/></svg>
                            </div>
                            <div class="eco-edit-status" style="width: 8px; height: 8px; border-radius: 50%; background: var(--primary); justify-self: center;"></div>
                            <div class="eco-field edit-name">
                                <span class="mobile-label">{{ __('Purpose') }}</span>
                                <input type="text" maxlength="255" class="eco-inline-input" value="{{ $drafts['saving.'.$saving->id]['name'] ?? $saving->name }}" placeholder="{{ __('Purpose') }}"
                                    aria-label="{{ __('Purpose') }}"
                                    wire:change="updateSaving({{ $saving->id }}, 'name', $event.target.value)" style="width: 100%;">
                                @error('drafts.saving.'.$saving->id.'.name') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                            </div>
                            <div class="eco-field edit-location">
                                <span class="mobile-label">{{ __('Bank/App') }}</span>
                                <input type="text" maxlength="255" class="eco-inline-input" value="{{ $drafts['saving.'.$saving->id]['location'] ?? $saving->location }}" placeholder="{{ __('Bank/App') }}"
                                    aria-label="{{ __('Bank/App') }}"
                                    wire:change="updateSaving({{ $saving->id }}, 'location', $event.target.value)" style="width: 100%;">
                                @error('drafts.saving.'.$saving->id.'.location') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                            </div>
                            <div class="eco-field edit-saver">
                                <span class="mobile-label">{{ __('Saver') }}</span>
                                <select class="eco-inline-select" style="width: 100%;"
                                    aria-label="{{ __('Saver') }}"
                                    wire:change="updateSaving({{ $saving->id }}, 'saver_id', $event.target.value)">
                                    <option value="" @if(!$saving->saver_id) selected @endif>{{ __('Saver') }}</option>
                                    @foreach($this->users as $user)
                                        <option value="{{ $user->id }}" @if($saving->saver_id == $user->id) selected @endif>{{ $user->name }}</option>
                                    @endforeach
                                </select>
                                @error('drafts.saving.'.$saving->id.'.saver_id') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                            </div>
                            <div class="eco-field edit-amount">
                                <span class="mobile-label">{{ __('Amount') }}</span>
                                <input type="text" inputmode="decimal" autocomplete="off" spellcheck="false" required class="eco-inline-input eco-inline-amount" value="{{ $drafts['saving.'.$saving->id]['amount'] ?? $saving->amount }}" placeholder="0" style="width: 100%;"
                                    aria-label="{{ __('Amount') }}"
                                    wire:change="updateSaving({{ $saving->id }}, 'amount', $event.target.value)">
                                @error('drafts.saving.'.$saving->id.'.amount') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                            </div>
                            <div class="eco-edit-delete" style="display: flex; justify-content: flex-end;">
                                <button wire:click="deleteSaving({{ $saving->id }})" wire:confirm="{{ __('Delete this monthly saving row?') }}" class="eco-delete-btn">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>
                                </button>
                            </div>
                        @else
                            <div style="width: 8px; height: 8px; border-radius: 50%; background: var(--primary); justify-self: center;" class="desktop-only"></div>
                            <div class="eco-mobile-stack">
                                <div class="eco-field">
                                    <span class="mobile-label">{{ __('Name') }}</span>
                                    <span style="font-weight: 700; padding: 6px 0;">{{ $saving->name ?: '—' }}</span>
                                </div>

                                <div class="eco-field">
                                    <span class="mobile-label">{{ __('Bank/Saver') }}</span>
                                    <div style="min-width: 0; display: flex; flex-direction: column;">
                                        <span style="font-size: 13px; font-weight: 600; color: var(--text-muted); line-height: 1.2;">
                                            {{ $saving->location ?: '—' }}
                                        </span>
                                        <span style="font-size: 11px; color: var(--text-muted); opacity: 0.8; line-height: 1.2;">
                                            {{ $this->users->find($saving->saver_id)?->name ?: '—' }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div class="eco-field">
                                <span class="mobile-label">{{ __('Amount') }}</span>
                                <div style="text-align: right; min-width: 0;">
                                    <div style="font-weight: 900; font-family: var(--font-heading); color: var(--primary);">
                                        {{ \App\Support\Money::format($saving->amount) }} kr
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                    @empty
                    <div style="text-align: center; color: var(--slate-400); padding: 20px; font-size: 13px;">{{ __('No savings recorded.') }}</div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Categories Card -->
        <div class="card economy-categories-card" style="flex: 0 0 360px;">
            <div class="card-header">
                <div>
                    <h3 style="font-weight: 900;">{{ __('Categories') }}</h3>
                </div>
                @if($isEditing)
                <button wire:click="addExpenseCategoryRow" class="eco-add-btn" title="{{ __('Add category') }}">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
                </button>
                @endif
            </div>
            <div class="eco-grid-table {{ $isEditing ? 'eco-edit-table' : 'view-mode' }}">
                <div class="eco-grid-header categories-grid">
                    @if($isEditing) <div style="width: 20px;"></div> @endif
                    <div></div>
                    <div>{{ __('Name') }}</div>
                    <div style="text-align: right;">{{ __('Total Sum') }}</div>
                    @if($isEditing) <div style="width: 40px;"></div> @endif
                </div>
                <div class="eco-grid-body"
                    x-init="if (typeof Sortable !== 'undefined') new Sortable($el, {
                        handle: '.eco-drag-handle',
                        draggable: '.eco-grid-row',
                        animation: 150,
                        onEnd: (evt) => {
                            let ids = Array.from($el.querySelectorAll('[wire\\:key]')).map(el => el.getAttribute('wire:key').split('-')[1]);
                            $wire.reorder('category', ids);
                        }
                    })">
                    @forelse($this->expenseCategories as $category)
                    @php
                        $catTotal = $this->expenses->where('category', $category->name)->sum('amount');
                    @endphp
                    <div class="eco-grid-row categories-grid {{ $isEditing ? 'eco-edit-card category-edit-card' : '' }}" wire:key="category-{{ $category->id }}" @if($isEditing) data-editor-label="{{ __('Category') }}" @endif>
                        @if($isEditing)
                        <div class="eco-drag-handle eco-edit-handle" style="cursor: grab; color: var(--slate-300); display: flex; align-items: center; justify-content: center;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="5" r="1"/><circle cx="9" cy="12" r="1"/><circle cx="9" cy="19" r="1"/><circle cx="15" cy="5" r="1"/><circle cx="15" cy="12" r="1"/><circle cx="15" cy="19" r="1"/></svg>
                        </div>
                        @endif
                        <div class="eco-edit-status" style="width: 8px; height: 8px; border-radius: 50%; background: var(--primary); justify-self: center;"></div>
                        @if($isEditing)
                            <div class="eco-field edit-name">
                                <span class="mobile-label">{{ __('Name') }}</span>
                                <input type="text" maxlength="255" class="eco-inline-input" value="{{ $categoryNames[$category->id] ?? $category->name }}" placeholder="{{ __('Category name') }}"
                                    aria-label="{{ __('Category name') }}"
                                    wire:change="updateExpenseCategory({{ $category->id }}, 'name', $event.target.value)">
                                @error('categoryNames.'.$category->id)
                                    <p class="field-error" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                        @else
                            <span style="font-weight: 700; padding: 6px 0;">{{ $category->name ?: '—' }}</span>
                        @endif
                        <div class="category-edit-total" style="font-size: 12px; font-weight: 900; color: var(--text-main); text-align: right; font-family: var(--font-heading);">
                            @if($isEditing)<span class="mobile-label">{{ __('Current total') }}</span>@endif
                            {{ \App\Support\Money::format($catTotal) }} kr
                        </div>
                        @if($isEditing)
                        <div class="eco-edit-delete" style="display: flex; justify-content: flex-end;">
                            <button wire:click="deleteExpenseCategory({{ $category->id }})" wire:confirm="{{ __('Delete this category? Existing expenses keep their current category text.') }}" class="eco-delete-btn">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>
                            </button>
                        </div>
                        @endif
                    </div>
                    @empty
                    <div style="text-align: center; color: var(--slate-400); padding: 20px; font-size: 13px;">{{ __('No categories yet.') }}</div>
                    @endforelse
                </div>
            </div>
        </div>

    </div>

    <!-- Expenses — full width -->
    <div class="card">
        <div class="card-header" style="border-radius: 24px 24px 0 0;">
            <div>
                <h3 style="font-weight: 900;">{{ __('Expenses') }}</h3>
                <div style="display: flex; gap: 12px; align-items: center; flex-wrap: wrap;">
                    <p style="font-size: 10px; font-weight: 800; text-transform: uppercase; color: var(--slate-400); margin: 0;">{{ __('Recurring & one-time') }}</p>
                    <div style="display: flex; gap: 8px; align-items: center; font-size: 9px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em;">
                        <span style="display: flex; gap: 4px; align-items: center; color: var(--primary);">
                            <span style="width: 5px; height: 5px; border-radius: 50%; background: var(--primary);"></span>
                            {{ __('Split: Divide equally') }}
                        </span>
                        <span style="display: flex; gap: 4px; align-items: center; color: var(--warning);">
                            <span style="width: 5px; height: 5px; border-radius: 50%; background: var(--warning);"></span>
                            {{ __('Delay: Pay later (not 25th)') }}
                        </span>
                        <span style="display: flex; gap: 4px; align-items: center; color: var(--danger);">
                            <span style="width: 5px; height: 5px; border-radius: 50%; background: var(--danger);"></span>
                            {{ __('One-time: Remove after snapshot') }}
                        </span>
                    </div>
                </div>
            </div>
            @if($isEditing)
            <button wire:click="addExpenseRow" class="eco-add-btn" title="{{ __('Add expense') }}">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
            </button>
            @endif
        </div>

        <div class="eco-grid-table {{ $isEditing ? 'eco-edit-table' : 'view-mode' }}">
            <div class="eco-grid-header expenses-grid">
                @if($isEditing) <div style="width: 20px;"></div> @endif
                <div>{{ __('Name') }}</div>
                <div>{{ __('Category') }}</div>
                <div>{{ __('Payer(s)') }}</div>
                <div>{{ __('Handling') }}</div>
                <div>{{ __('Options') }}</div>
                <div style="text-align: right;">{{ __('Amount') }}</div>
                @if($isEditing) <div></div> @endif
            </div>
            <div class="eco-grid-body"
                x-init="if (typeof Sortable !== 'undefined') new Sortable($el, {
                    handle: '.eco-drag-handle',
                    draggable: '.eco-grid-row',
                    animation: 150,
                    onEnd: (evt) => {
                        let ids = Array.from($el.querySelectorAll('[wire\\:key]')).map(el => el.getAttribute('wire:key').split('-')[1]);
                        $wire.reorder('expense', ids);
                    }
                })">
                @forelse($this->expenses as $expense)
                    @php $payers = $this->users->whereIn('id', $expense->payer_ids ?? []); @endphp
                <div class="eco-grid-row expenses-grid {{ $isEditing ? 'eco-edit-card expense-edit-card' : '' }}" wire:key="expense-{{ $expense->id }}">
                    @if($isEditing)
                        {{-- Compact rows on desktop, labeled cards on mobile. --}}
                        <div class="eco-row-header">
                            <div class="eco-drag-handle" style="cursor: grab; color: var(--slate-300); display: flex; align-items: center; justify-content: center;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="5" r="1"/><circle cx="9" cy="12" r="1"/><circle cx="9" cy="19" r="1"/><circle cx="15" cy="5" r="1"/><circle cx="15" cy="12" r="1"/><circle cx="15" cy="19" r="1"/></svg>
                            </div>
                            <span class="eco-edit-card-title mobile-only">{{ __('Expense') }} {{ $loop->iteration }}</span>
                            <button wire:click="deleteExpense({{ $expense->id }})" wire:confirm="{{ __('Delete this expense?') }}" class="eco-delete-btn mobile-only">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>
                            </button>
                        </div>
                        <div class="eco-mobile-row expense-primary-fields">
                            <div class="eco-field">
                                <span class="mobile-label">{{ __('Name') }}</span>
                                <input type="text" maxlength="255" class="eco-inline-input" value="{{ $drafts['expense.'.$expense->id]['name'] ?? $expense->name }}" placeholder="{{ __('Expense name') }}"
                                    aria-label="{{ __('Expense name') }}" wire:change="updateExpense({{ $expense->id }}, 'name', $event.target.value)">
                                @error('drafts.expense.'.$expense->id.'.name') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                            </div>
                            <div class="eco-field">
                                <span class="mobile-label">{{ __('Category') }}</span>
                                <select class="eco-inline-select" style="width: 100%;"
                                    aria-label="{{ __('Category') }}" wire:change="updateExpense({{ $expense->id }}, 'category', $event.target.value)">
                                    <option value="" @selected(blank($expense->category))>—</option>
                                    @if(filled($expense->category) && !$this->expenseCategories->containsStrict('name', $expense->category))
                                        <option selected value="{{ $expense->category }}">{{ $expense->category }}</option>
                                    @endif
                                    @foreach($this->expenseCategories as $cat)
                                        <option value="{{ $cat->name }}" @if($expense->category === $cat->name) selected @endif>{{ $cat->name }}</option>
                                    @endforeach
                                </select>
                                @error('drafts.expense.'.$expense->id.'.category') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                            </div>
                        </div>
                        <div class="eco-field expense-payers" style="overflow: visible;">
                            <span class="mobile-label">{{ __('Payer(s)') }}</span>
                            <div class="eco-payer-dropdown" x-data="{
                                open: false, dropUp: false, maxHeight: 0,
                                positionMenu() {
                                    if (!this.open) return;
                                    const box = this.$refs.trigger.getBoundingClientRect();
                                    const tabs = document.querySelector('.mobile-tabbar')?.getBoundingClientRect();
                                    const bottom = tabs?.height ? tabs.top : window.innerHeight;
                                    const above = box.top - 12;
                                    const below = bottom - box.bottom - 12;
                                    this.dropUp = below < 240 && above > below;
                                    this.maxHeight = Math.max(60, Math.min(300, this.dropUp ? above : below));
                                }
                            }" @resize.window="positionMenu()" @scroll.window.throttle.100ms="positionMenu()"
                                @keydown.tab="requestAnimationFrame(() => { if (!$el.contains(document.activeElement)) open = false })" @click.outside="open = false" @keydown.escape.stop.prevent="open = false; $refs.trigger.focus()" style="width: 100%;">
                                <button type="button" class="eco-payer-trigger" x-ref="trigger" :aria-expanded="open" aria-controls="expense-payers-{{ $expense->id }}"
                                    @click="open = !open; positionMenu()"
                                    aria-label="{{ __('Payer(s)') }} · {{ $payers->pluck('name')->implode(', ') ?: __('None') }}"
                                    style="width: 100%; justify-content: space-between;">
                                    @if($payers->isNotEmpty())
                                        <span class="eco-payer-tags" style="flex: 1; overflow: hidden;">
                                            @foreach($payers as $pUser)
                                                <span class="eco-payer-tag">{{ $pUser->name }}</span>
                                            @endforeach
                                        </span>
                                    @else
                                        <span class="eco-payer-placeholder">{{ __('None') }}</span>
                                    @endif
                                    <svg class="eco-payer-chevron" xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                                </button>
                                <div id="expense-payers-{{ $expense->id }}" class="eco-payer-menu" x-cloak x-show="open" :style="{ maxHeight: maxHeight + 'px' }" :class="{ 'eco-drop-up': dropUp }" x-transition.opacity.duration.150ms>
                                    @foreach($this->users as $user)
                                    <label class="eco-payer-option">
                                        <input type="checkbox"
                                            @if(in_array($user->id, $expense->payer_ids ?? [])) checked @endif
                                            wire:click="toggleExpensePayer({{ $expense->id }}, {{ $user->id }})">
                                        <span>{{ $user->name }}</span>
                                    </label>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        <div class="eco-mobile-row expense-payment-fields">
                            <div class="eco-field">
                                <span class="mobile-label">{{ __('Handling') }}</span>
                                <select class="eco-inline-select" style="width: 100%;"
                                    aria-label="{{ __('Handling') }}" wire:change="updateExpense({{ $expense->id }}, 'handling', $event.target.value)">
                                    <option value="" @selected(blank($expense->handling))>—</option>
                                    @if(filled($expense->handling) && !in_array($expense->handling, ['Autogiro', 'Manuellt', 'E-faktura', 'Swish'], true))
                                        <option selected value="{{ $expense->handling }}">{{ $expense->handling }}</option>
                                    @endif
                                    <option value="Autogiro" @if($expense->handling === 'Autogiro') selected @endif>{{ __('Autogiro') }}</option>
                                    <option value="Manuellt" @if($expense->handling === 'Manuellt') selected @endif>{{ __('Manuellt') }}</option>
                                    <option value="E-faktura" @if($expense->handling === 'E-faktura') selected @endif>{{ __('E-faktura') }}</option>
                                    <option value="Swish" @if($expense->handling === 'Swish') selected @endif>{{ __('Swish') }}</option>
                                </select>
                                @error('drafts.expense.'.$expense->id.'.handling') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                            </div>
                            <div class="eco-field">
                                <span class="mobile-label">{{ __('Options') }}</span>
                                <div style="display: flex; gap: 8px; align-items: center; height: 100%; flex-wrap: wrap;">
                                    <label class="eco-toggle-label" title="{{ __('Split cost') }}">
                                        <input type="checkbox" @if($expense->split) checked @endif
                                            wire:change="updateExpense({{ $expense->id }}, 'split', $event.target.checked ? 1 : 0)">
                                        <span class="eco-toggle-text">{{ __('Split') }}</span>
                                    </label>
                                    <label class="eco-toggle-label" title="{{ __('Delayed payment') }}">
                                        <input type="checkbox" @if($expense->delayed) checked @endif
                                            wire:change="updateExpense({{ $expense->id }}, 'delayed', $event.target.checked ? 1 : 0)">
                                        <span class="eco-toggle-text eco-toggle-warn">{{ __('Delay') }}</span>
                                    </label>
                                    <label class="eco-toggle-label" title="{{ __('Delete after monthly snapshot') }}">
                                        <input type="checkbox" @if($expense->one_time_fee) checked @endif
                                            wire:change="updateExpense({{ $expense->id }}, 'one_time_fee', $event.target.checked ? 1 : 0)">
                                        <span class="eco-toggle-text eco-toggle-danger">{{ __('One-time') }}</span>
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div class="eco-field expense-amount" style="text-align: right;">
                            <span class="mobile-label">{{ __('Amount') }}</span>
                            <div style="display: flex; align-items: center; justify-content: flex-end; gap: 4px;">
                                <input type="text" inputmode="decimal" autocomplete="off" spellcheck="false" required class="eco-inline-input eco-inline-amount" value="{{ $drafts['expense.'.$expense->id]['amount'] ?? $expense->amount }}" placeholder="0" style="width: 100%;"
                                    aria-label="{{ __('Amount') }}" wire:change="updateExpense({{ $expense->id }}, 'amount', $event.target.value)">
                            </div>
                            @error('drafts.expense.'.$expense->id.'.amount') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                        </div>
                        {{-- Desktop Delete Button Column (7th child) --}}
                        <div class="desktop-only expense-delete" style="display: flex; justify-content: flex-end; align-items: center;">
                            <button wire:click="deleteExpense({{ $expense->id }})" wire:confirm="{{ __('Delete this expense?') }}" class="eco-delete-btn">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>
                            </button>
                        </div>
                    @else
                        {{-- New Premium Summary Card for View Mode (Mobile Only) --}}
                        <div class="mobile-only" style="width: 100%;">
                            <div class="expense-view-header">
                                <div class="expense-view-name">{{ $expense->name ?: '—' }}</div>
                                <div class="expense-view-amount">{{ \App\Support\Money::format($expense->amount) }} kr</div>
                            </div>
                            <div class="expense-view-category">{{ filled($expense->category) ? $expense->category : __('No category') }}</div>

                            @if($expense->handling)
                                <div class="expense-handling">{{ __('Handling') }} · {{ __($expense->handling) }}</div>
                            @endif
                            @include('livewire.economy.expense-options')
                            @if($payers->isNotEmpty())
                                <div class="expense-view-details" style="grid-template-columns: 1fr;">
                                    <div class="expense-detail-item">
                                        <span class="expense-detail-label">{{ __('Payer(s)') }}</span>
                                        <div class="eco-payer-tags" style="margin-top: 2px;">
                                            @foreach($payers as $pUser)
                                                <span class="eco-payer-tag" style="line-height: 1.2; padding: 2px 8px;">{{ $pUser->name }}</span>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>

                        {{-- Standard Grid Layout for Desktop (View Mode) --}}
                        <div class="force-desktop-grid">
                            <div class="eco-field">
                                <span style="font-weight: 700;">{{ $expense->name ?: '—' }}</span>
                            </div>
                            <div class="eco-field">
                                <span style="font-weight: 600; color: var(--text-muted); font-size: 13px;">{{ $expense->category ?: '—' }}</span>
                            </div>
                            <div class="eco-field">
                                <div class="eco-payer-tags">
                                    @foreach($payers as $pUser)
                                        <span class="eco-payer-tag">{{ $pUser->name }}</span>
                                    @endforeach
                                </div>
                            </div>
                            <div class="eco-field">
                                <span style="font-weight: 600; color: var(--text-muted); font-size: 13px;">{{ $expense->handling ? __($expense->handling) : '—' }}</span>
                            </div>
                            <div class="eco-field">
                                @include('livewire.economy.expense-options')
                            </div>
                            <div class="eco-field" style="text-align: right;">
                                <div style="font-weight: 900; font-family: var(--font-heading); color: var(--danger);">
                                    {{ \App\Support\Money::format($expense->amount) }} kr
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
                @empty
                <div style="text-align: center; color: var(--slate-400); padding: 40px; font-size: 13px;">{{ __('No expenses recorded. Click + to add one.') }}</div>
                @endforelse

                @if($isEditing)
                <button type="button" wire:click="addExpenseRow" class="eco-table-footer-add">
                    <span class="eco-table-footer-add-icon" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
                    </span>
                    <span>{{ __('Add expense row') }}</span>
                </button>
                @endif
            </div>
        </div>
    </div>
</div>
