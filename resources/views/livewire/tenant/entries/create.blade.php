@php $cur = $currencies->firstWhere('id', $currencyId); @endphp
<div class="grid lg:grid-cols-[minmax(0,680px)_1fr] gap-5 items-start">
    <x-form-card :grid="false" :title="$editId ? __('Edit entry') : ($mode === 'transfer' ? __('Transfer') : __('New entry'))" icon="right-left"
                 :subtitle="$mode === 'transfer' ? __('Move a balance from one account to another.') : ($side === 'credit' ? __('Credit: the customer gives money, we owe them more.') : __('Debit: the customer takes money, they owe us more.'))"
                 :save-label="$editId ? __('Save changes') : __('Save')" :save-class="$mode === 'transfer' ? 'btn-brand' : ($side === 'credit' ? 'btn-credit' : 'btn-debit')"
                 :cancel="$account ? route('accounts.show', $account) : route('journal')">
        @unless ($editId)
            <x-slot:tools>
                <div class="seg">
                    <button type="button" wire:click="$set('mode', 'entry')" class="seg-item" aria-pressed="{{ $mode === 'entry' ? 'true' : 'false' }}">{{ __('Credit / Debit') }}</button>
                    <button type="button" wire:click="$set('mode', 'transfer')" class="seg-item" aria-pressed="{{ $mode === 'transfer' ? 'true' : 'false' }}">{{ __('Transfer') }}</button>
                </div>
            </x-slot:tools>
        @endunless

        @if ($mode === 'entry')
            <div class="grid grid-cols-2 gap-2.5">
                <button type="button" wire:click="$set('side', 'credit')" aria-pressed="{{ $side === 'credit' ? 'true' : 'false' }}"
                        class="h-12 rounded-[10px] border-[1.5px] font-bold text-[15px] flex items-center justify-center gap-2 transition-colors {{ $side === 'credit' ? 'bg-credit text-white border-credit shadow-[0_4px_12px_-4px_rgba(21,128,61,.55)]' : 'bg-white border-[#D5DEE3] text-credit hover:border-credit' }}">
                    {!! fa('arrow-up') !!} {{ __('Credit') }}
                </button>
                <button type="button" wire:click="$set('side', 'debit')" aria-pressed="{{ $side === 'debit' ? 'true' : 'false' }}"
                        class="h-12 rounded-[10px] border-[1.5px] font-bold text-[15px] flex items-center justify-center gap-2 transition-colors {{ $side === 'debit' ? 'bg-debit text-white border-debit shadow-[0_4px_12px_-4px_rgba(194,65,12,.55)]' : 'bg-white border-[#D5DEE3] text-debit hover:border-debit' }}">
                    {!! fa('arrow-down') !!} {{ __('Debit') }}
                </button>
            </div>
        @endif

        <div class="form-grid">
            <div wire:key="acc-{{ $accountId ?? 'none' }}" class="{{ $mode === 'transfer' ? '' : 'sm:col-span-2' }}">
                <x-account-picker wire:model.live="accountId" :selected="$account" :label="$mode === 'transfer' ? __('From account (debit)') : __('Account')" />
                @error('accountId')<p class="error" role="alert">{{ $message }}</p>@enderror
            </div>
            @if ($mode === 'transfer')
                <div wire:key="to-{{ $toAccountId ?? 'none' }}">
                    <x-account-picker wire:model.live="toAccountId" :selected="$to" :label="__('To account (credit)')" />
                    @error('toAccountId')<p class="error" role="alert">{{ $message }}</p>@enderror
                </div>
            @endif

            <div class="sm:col-span-2"><x-currency-picker :currencies="$currencies" :selected="$currencyId" /></div>

            <x-field :label="__('Amount')" for="amount" error="amount" required wide>
                <div class="relative">
                    <input id="amount" x-data x-amount wire:model.live.debounce.400ms="amount" class="input amount-input num" placeholder="0" autocomplete="off">
                    <span class="absolute inset-y-0 end-4 flex items-center text-muted font-bold num">{{ $cur?->code }}</span>
                </div>
            </x-field>

            @if ($mode === 'entry')
                <label class="sm:col-span-2 flex items-center gap-3 p-3 rounded-[10px] bg-[#F3F6F7] border border-line cursor-pointer">
                    <span class="relative inline-flex">
                        <input type="checkbox" wire:model.live="cash" class="peer sr-only">
                        <span class="w-11 h-6 rounded-full bg-[#C5D2D7] peer-checked:bg-brand transition-colors peer-focus-visible:ring-2 peer-focus-visible:ring-brand/40"></span>
                        <span class="absolute top-0.5 start-0.5 w-5 h-5 rounded-full bg-white shadow transition-transform peer-checked:translate-x-5 rtl:peer-checked:-translate-x-5"></span>
                    </span>
                    <span class="flex-1">
                        <span class="block font-bold text-[13.5px]">{{ $side === 'credit' ? __('Into the cash') : __('From the cash') }}</span>
                        <span class="block text-[12px] text-muted">{{ $cash ? __('The till changes by this amount.') : __('Only the account changes; the till does not.') }}</span>
                    </span>
                </label>
            @endif

            <x-field :label="__('Description')" for="description">
                <input id="description" wire:model="description" class="input" placeholder="{{ __('e.g. by hand of …, receipt …') }}">
            </x-field>
            <x-field :label="__('Date and time')" for="date" error="date">
                <input id="date" type="datetime-local" wire:model="date" class="input num" dir="ltr">
            </x-field>
        </div>
    </x-form-card>

    <aside class="space-y-3">
        @if ($account)
            <div class="card p-4">
                <div class="text-[12.5px] text-muted font-semibold">{{ $account->name }} · {{ $cur?->name() }}</div>
                <div class="grid grid-cols-2 gap-3 mt-2">
                    <div>
                        <div class="text-[12px] text-muted">{{ __('Balance now') }}</div>
                        <x-amount :value="$balance" :currency="$cur?->code" class="text-[17px]" />
                    </div>
                    <div>
                        <div class="text-[12px] text-muted">{{ __('After this') }}</div>
                        <x-amount :value="$after" :currency="$cur?->code" class="text-[17px]" />
                    </div>
                </div>
                <a href="{{ route('accounts.show', ['account' => $account, 'c' => $currencyId]) }}" wire:navigate class="mt-3 inline-flex text-[13px] font-bold text-brand">{{ __('Open statement') }}</a>
            </div>
        @endif
        @if ($last)
            <div class="card p-4 bg-credit-soft border-[#CFE3D6]">
                <div class="flex items-center gap-2 font-bold text-credit-ink">{!! icon('check') !!} {{ __('Saved as #:n.', ['n' => $last['number']]) }}</div>
                <a href="{{ route('accounts.show', ['account' => $last['account'], 'c' => $last['currency']]) }}" wire:navigate class="text-[13px] font-bold text-brand">{{ $last['name'] }} — {{ __('Open statement') }}</a>
                <div class="flex flex-wrap gap-2 mt-2.5">
                    <a href="{{ route('tx.slip', ['transaction' => $last['id'], 'print' => 1]) }}" target="_blank" rel="noopener" class="btn-ghost btn-sm">{!! icon('print', 'w-4 h-4') !!} {{ __('Print slip') }}</a>
                    @if ($last['wa'] ?? false)<a href="{{ route('tx.whatsapp', $last['id']) }}" target="_blank" rel="noopener" class="btn-soft btn-sm">{!! icon('whatsapp', 'w-4 h-4') !!} {{ __('Send on WhatsApp') }}</a>@endif
                </div>
            </div>
        @endif
    </aside>
</div>
