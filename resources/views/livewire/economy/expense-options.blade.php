@if($expense->split || $expense->delayed || $expense->one_time_fee)
    <div class="eco-payer-tags">
        @if($expense->split)
            <span class="eco-payer-tag">{{ __('Split') }}</span>
        @endif
        @if($expense->delayed)
            <span class="eco-payer-tag" style="background: var(--warning-soft); color: var(--warning);">{{ __('Delayed') }}</span>
        @endif
        @if($expense->one_time_fee)
            <span class="eco-payer-tag" style="background: var(--danger); color: white;">{{ __('One-time') }}</span>
        @endif
    </div>
@endif
