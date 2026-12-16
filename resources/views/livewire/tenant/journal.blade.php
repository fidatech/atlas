<div class="space-y-3">
    <div class="grid grid-cols-2 sm:grid-cols-[1fr_150px_150px_150px] gap-2">
        <div class="relative col-span-2 sm:col-span-1">
            <input type="search" wire:model.live.debounce.400ms="q" class="input ps-10" placeholder="{{ __('Number or description') }}">
            <span class="absolute inset-y-0 start-3 flex items-center text-muted pointer-events-none">{!! icon('search', 'w-[18px] h-[18px]') !!}</span>
        </div>
        <select wire:model.live="type" class="select">
            <option value="">{{ __('All types') }}</option>
            @foreach ($types as $t)<option value="{{ $t }}">{{ __('tx.'.$t) }}</option>@endforeach
        </select>
        <select wire:model.live="user" class="select">
            <option value="">{{ __('All users') }}</option>
            @foreach ($users as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach
        </select>
        <input type="date" wire:model.live="date" class="input num col-span-2 sm:col-span-1" dir="ltr">
    </div>
    @if ($canVoided)
        <div class="seg max-w-[320px]">
            <button type="button" wire:click="$set('status', 'posted')" class="seg-item" aria-pressed="{{ $status === 'posted' ? 'true' : 'false' }}">{{ __('Active') }}</button>
            <button type="button" wire:click="$set('status', 'voided')" class="seg-item" aria-pressed="{{ $status === 'voided' ? 'true' : 'false' }}">{{ __('Deleted') }}</button>
        </div>
    @endif

    <div class="card overflow-hidden" wire:loading.class="opacity-60">
        @forelse ($txs as $tx)
            <div class="flex items-stretch" wire:key="tx-{{ $tx->id }}">
                <div class="flex-1 min-w-0"><x-tx-row :tx="$tx" :show-date="true" /></div>
                @can('transactions.void')
                    <div class="flex items-center pe-2 border-b border-divider">
                        @if ($tx->status === 'posted')
                            <button type="button" wire:click="void({{ $tx->id }})" wire:confirm="{{ __('Delete transaction #:n? Other users will be notified.', ['n' => $tx->number]) }}" class="w-9 h-9 rounded-lg text-muted hover:text-debit hover:bg-debit-soft flex items-center justify-center" title="{{ __('Delete') }}">{!! icon('trash', 'w-4 h-4') !!}</button>
                        @elseif (! str_starts_with((string) $tx->void_reason, 'edited'))
                            <button type="button" wire:click="restore({{ $tx->id }})" class="w-9 h-9 rounded-lg text-muted hover:text-credit hover:bg-credit-soft flex items-center justify-center" title="{{ __('Restore') }}">{!! icon('undo', 'w-4 h-4') !!}</button>
                        @endif
                    </div>
                @endcan
            </div>
        @empty
            <div class="px-4 py-12 text-center text-muted">{{ __('No transactions found.') }}</div>
        @endforelse
    </div>
    <div class="flex justify-end">{{ $txs->onEachSide(1)->links('components.pager') }}</div>
</div>
