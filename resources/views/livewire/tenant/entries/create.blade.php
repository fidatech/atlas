@php $cur = $currencies->firstWhere('id', $currencyId); @endphp
<div class="grid lg:grid-cols-[minmax(0,620px)_1fr] gap-5 items-start">
    <form wire:submit="save" class="space-y-3.5">
        @unless ($editId)
            <div class="seg">
                <button type="button" wire:click="$set('mode', 'entry')" class="seg-item" aria-pressed="{{ $mode === 'entry' ? 'true' : 'false' }}">{!! icon('journal', 'w-4 h-4') !!}&nbsp;{{ __('Credit / Debit') }}</button>
                <button type="button" wire:click="$set('mode', 'transfer')" class="seg-item" aria-pressed="{{ $mode === 'transfer' ? 'true' : 'false' }}">{!! icon('transfer', 'w-4 h-4') !!}&nbsp;{{ __('Transfer') }}</button>
            </div>
        @endunless

        <div class="card p-4 space-y-4">
            @if ($mode === 'entry')
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" wire:click="$set('side', 'credit')"
                            class="h-14 rounded-[16px] border-2 font-extrabold text-[16px] flex items-center justify-center gap-2 {{ $side === 'credit' ? 'bg-credit text-white border-credit' : 'bg-white border-line text-credit' }}">
                        <span class="text-[20px]">↑</span> {{ __('Credit') }}
                    </button>
                    <button type="button" wire:click="$set('side', 'debit')"
                            class="h-14 rounded-[16px] border-2 font-extrabold text-[16px] flex items-center justify-center gap-2 {{ $side === 'debit' ? 'bg-debit text-white border-debit' : 'bg-white border-line text-debit' }}">
                        <span class="text-[20px]">↓</span> {{ __('Debit') }}
                    </button>
                </div>
                <p class="text-[12.5px] text-muted -mt-2">{{ $side === 'credit' ? __('Credit: the customer gives money, we owe them more.') : __('Debit: the customer takes money, they owe us more.') }}</p>
            @endif

            <div wire:key="acc-{{ $accountId ?? 'none' }}">
                <x-account-picker wire:model.live="accountId" :selected="$account" :label="$mode === 'transfer' ? __('From account (debit)') : __('Account')" />
                @error('accountId')<p class="error">{{ $message }}</p>@enderror
            </div>
            @if ($mode === 'transfer')
                <div wire:key="to-{{ $toAccountId ?? 'none' }}">
                    <x-account-picker wire:model.live="toAccountId" :selected="$to" :label="__('To account (credit)')" />
                    @error('toAccountId')<p class="error">{{ $message }}</p>@enderror
                </div>
            @endif

            <x-currency-picker :currencies="$currencies" :selected="$currencyId" />

            <div>
                <label class="field-label" for="amount">{{ __('Amount') }}</label>
                <div class="relative">
                    <input id="amount" x-data x-amount wire:model.live.debounce.400ms="amount" class="input h-14 text-[24px] font-extrabold num text-center" placeholder="0" autocomplete="off">
                    <span class="absolute inset-y-0 end-4 flex items-center text-muted font-bold num">{{ $cur?->code }}</span>
                </div>
                @error('amount')<p class="error">{{ $message }}</p>@enderror
            </div>

            @if ($mode === 'entry')
                <label class="flex items-center gap-3 p-3 rounded-[14px] bg-chip cursor-pointer">
                    <span class="relative inline-flex">
                        <input type="checkbox" wire:model.live="cash" class="peer sr-only">
                        <span class="w-11 h-6 rounded-full bg-[#C5D2D7] peer-checked:bg-brand transition-colors"></span>
                        <span class="absolute top-0.5 start-0.5 w-5 h-5 rounded-full bg-white shadow transition-transform peer-checked:translate-x-5 rtl:peer-checked:-translate-x-5"></span>
                    </span>
                    <span class="flex-1">
                        <span class="block font-bold text-[14px]">{{ $side === 'credit' ? __('Into the cash') : __('From the cash') }}</span>
                        <span class="block text-[12px] text-muted">{{ $cash ? __('The till changes by this amount.') : __('Only the account changes; the till does not.') }}</span>
                    </span>
                </label>
            @endif

            <div>
                <label class="field-label" for="description">{{ __('Description') }}</label>
                <input id="description" wire:model="description" class="input" placeholder="{{ __('e.g. by hand of …, receipt …') }}">
            </div>
            <div>
                <label class="field-label" for="date">{{ __('Date and time') }}</label>
                <input id="date" type="datetime-local" wire:model="date" class="input num" dir="ltr">
                @error('date')<p class="error">{{ $message }}</p>@enderror
            </div>
        </div>

        <button class="w-full h-14 text-[16px] {{ $mode === 'transfer' ? 'btn-brand' : ($side === 'credit' ? 'btn-credit' : 'btn-debit') }}" wire:loading.attr="disabled" wire:target="save">
            <span wire:loading.remove wire:target="save">{!! icon('check') !!} {{ $editId ? __('Save changes') : __('Save') }}</span>
            <span wire:loading wire:target="save">{{ __('Saving…') }}</span>
        </button>
    </form>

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
