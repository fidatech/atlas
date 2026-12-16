<div class="grid lg:grid-cols-[1fr_360px] gap-4 items-start">
    <div class="space-y-3 min-w-0">
        <div class="flex items-center gap-2">
            <input type="month" wire:model.live="month" class="input w-auto num" dir="ltr">
            @can('expenses.create')
                <button type="button" wire:click="$toggle('showForm')" class="btn-brand lg:hidden">{!! icon('plus') !!} {{ __('Expense') }}</button>
            @endcan
        </div>
        <div class="card overflow-hidden">
            @forelse ($txs as $tx)
                <x-tx-row :tx="$tx" :show-date="true" />
            @empty
                <div class="px-4 py-12 text-center text-muted">{{ __('No expenses this month.') }}</div>
            @endforelse
        </div>
        <div class="flex justify-end">{{ $txs->onEachSide(1)->links('components.pager') }}</div>
    </div>

    <aside class="space-y-3">
        @can('expenses.create')
            <form wire:submit="save" class="card p-4 space-y-3 {{ $showForm ? '' : 'hidden lg:block' }}">
                <div class="font-extrabold">{{ __('New expense') }}</div>
                <div>
                    <label class="field-label">{{ __('Expense type') }}</label>
                    <select wire:model="expenseAccountId" class="select">
                        @foreach ($expenseAccounts as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach
                    </select>
                    @can('accounts.create')<a href="{{ route('accounts.create', ['type' => 'expense']) }}" wire:navigate class="text-[12.5px] font-bold text-brand">+ {{ __('Add expense type') }}</a>@endcan
                </div>
                <x-currency-picker :currencies="$currencies" :selected="$currencyId" />
                <div>
                    <label class="field-label">{{ __('Amount') }}</label>
                    <input x-data x-amount wire:model="amount" class="input h-12 text-[18px] font-extrabold num text-center" placeholder="0">
                    @error('amount')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="field-label">{{ __('Description') }}</label>
                    <input wire:model="description" class="input">
                    @error('description')<p class="error">{{ $message }}</p>@enderror
                </div>
                <button class="btn-debit w-full" wire:loading.attr="disabled">{!! icon('check') !!} {{ __('Pay from cash') }}</button>
            </form>
        @endcan
        <div class="card overflow-hidden">
            <div class="px-4 py-3 border-b border-divider font-extrabold">{{ __('This month by type') }}</div>
            @forelse ($byAccount as $r)
                <div class="flex justify-between px-4 py-2.5 border-b border-divider last:border-b-0 text-[14px]">
                    <span>{{ $expenseAccounts->firstWhere('id', $r->account_id)?->name ?? '—' }}</span>
                    <span class="num font-bold text-debit">{{ money($r->total) }} {{ $allCurrencies[$r->currency_id]->code ?? '' }}</span>
                </div>
            @empty
                <div class="px-4 py-6 text-center text-muted text-[13px]">—</div>
            @endforelse
        </div>
    </aside>
</div>
