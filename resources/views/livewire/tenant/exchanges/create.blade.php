<div class="grid lg:grid-cols-[minmax(0,620px)_1fr] gap-5 items-start">
    <form wire:submit="save" class="space-y-3.5">
        <div class="card p-4 space-y-4">
            <div>
                <span class="field-label">{{ __('Settled through') }}</span>
                <div class="seg">
                    <button type="button" wire:click="$set('settlement', 'cash')" class="seg-item" aria-pressed="{{ $settlement === 'cash' ? 'true' : 'false' }}">{!! icon('cash', 'w-4 h-4') !!}&nbsp;{{ __('Cash') }}</button>
                    <button type="button" wire:click="$set('settlement', 'account')" class="seg-item" aria-pressed="{{ $settlement === 'account' ? 'true' : 'false' }}">{!! icon('users', 'w-4 h-4') !!}&nbsp;{{ __('Customer account') }}</button>
                </div>
            </div>
            <div wire:key="acc-{{ $accountId ?? 'none' }}">
                <x-account-picker wire:model.live="accountId" :selected="$account" :label="$settlement === 'account' ? __('Account') : __('Customer (optional)')" />
                @error('accountId')<p class="error">{{ $message }}</p>@enderror
            </div>

            {{-- Gives --}}
            <div class="rounded-[16px] border border-line p-3 space-y-2">
                <div class="flex items-center justify-between">
                    <span class="font-bold text-[14px] text-credit">↑ {{ __('Customer gives') }}</span>
                    <select wire:model.live="buyId" class="select h-9 w-[100px] text-[13px] num rounded-[10px]">
                        @foreach ($currencies as $c)<option value="{{ $c->id }}">{{ $c->code }}</option>@endforeach
                    </select>
                </div>
                <input x-data x-amount wire:model.live.debounce.450ms="buyAmount" class="input h-14 text-[22px] font-extrabold num text-center" placeholder="0">
                @error('buyAmount')<p class="error">{{ $message }}</p>@enderror
            </div>

            <div class="flex items-center gap-2">
                <div class="flex-1 relative">
                    <label class="field-label">{{ __('Rate') }}: 1 {{ $strong?->code }} =</label>
                    <input x-data x-amount wire:model.live.debounce.450ms="rate" class="input num text-center font-bold pe-14">
                    <span class="absolute bottom-0 end-3 h-12 flex items-center text-muted font-bold text-[13px] num">{{ $weak?->code }}</span>
                </div>
                <button type="button" wire:click="swap" class="icon-btn h-12 w-12 mt-6" title="{{ __('Swap') }}">{!! icon('exchange') !!}</button>
            </div>

            {{-- Receives --}}
            <div class="rounded-[16px] border border-line p-3 space-y-2">
                <div class="flex items-center justify-between">
                    <span class="font-bold text-[14px] text-debit">↓ {{ __('Customer receives') }}</span>
                    <select wire:model.live="sellId" class="select h-9 w-[100px] text-[13px] num rounded-[10px]">
                        @foreach ($currencies as $c)<option value="{{ $c->id }}">{{ $c->code }}</option>@endforeach
                    </select>
                </div>
                <input x-data x-amount wire:model.live.debounce.450ms="sellAmount" class="input h-14 text-[22px] font-extrabold num text-center" placeholder="0">
            </div>

            <div>
                <label class="field-label">{{ __('Description') }}</label>
                <input wire:model="description" class="input">
            </div>
        </div>
        <button class="btn-brand w-full h-14 text-[16px]" wire:loading.attr="disabled" wire:target="save">{!! icon('check') !!} {{ __('Save exchange') }}</button>
    </form>

    <aside class="space-y-3">
        @can('reports.profit')
            <div class="card p-4">
                <div class="text-[12.5px] text-muted font-semibold">{{ __('Profit at today\'s rates') }}</div>
                @if ($profit !== null)
                    <x-amount :value="$profit" currency="USD" class="text-[24px] font-extrabold block" />
                    <div class="text-[12px] text-muted mt-1">{{ __('Difference between what we receive and what we give, valued in USD at the rates in Settings.') }}</div>
                @else
                    <div class="text-muted">—</div>
                @endif
            </div>
        @endcan
        <div class="card p-4 text-[13px] text-muted">
            {{ $settlement === 'cash' ? __('Cash: the till receives what the customer gives and pays what they receive.') : __('Account: the customer\'s balance in one currency goes down and in the other goes up.') }}
        </div>
    </aside>
</div>
