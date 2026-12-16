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

    {{-- Totals: جمع, بنام and balance of the customers on the day and the day before, and the difference --}}
    @php
        $isToday = $days['day']->isToday();
        $boxes = [
            'today' => [$isToday ? __('Today') : __('This day'), $days['day']->format('Y-m-d'), 'brand'],
            'prev' => [$isToday ? __('Yesterday') : __('Day before'), $days['prev']->format('Y-m-d'), 'muted'],
            'diff' => [__('Difference'), __('today − yesterday'), 'accent'],
        ];
    @endphp
    <section x-data="{ box: 'today' }" class="space-y-2">
        <div class="seg lg:hidden">
            @foreach ($boxes as $k => [$label])
                <button type="button" @click="box = '{{ $k }}'" class="seg-item" :aria-pressed="box === '{{ $k }}'">{{ $label }}</button>
            @endforeach
        </div>
        <div class="grid lg:grid-cols-3 gap-3">
            @foreach ($boxes as $k => [$label, $sub, $tone])
                <div class="card overflow-hidden {{ $k === 'today' ? '' : 'max-lg:hidden' }}" :class="box === '{{ $k }}' ? 'max-lg:block!' : 'max-lg:hidden'">
                    <div class="flex items-center justify-between gap-2 px-4 py-3 border-b border-divider {{ $k === 'today' ? 'bg-brand-soft' : ($k === 'diff' ? 'bg-accent-soft' : 'bg-[#F6F9FA]') }}">
                        <span class="font-extrabold">{{ $label }}</span><span class="text-[12px] text-muted num" dir="ltr">{{ $sub }}</span>
                    </div>
                    @if ($days['rows'])
                        <table class="t">
                            <thead><tr><th></th><th class="text-end">{{ __('Credit') }}</th><th class="text-end">{{ __('Debit') }}</th><th class="text-end">{{ __('Balance') }}</th></tr></thead>
                            <tbody>
                            @foreach ($days['rows'] as $r)
                                @php $v = $r[$k]; @endphp
                                <tr>
                                    <td class="font-bold text-[12.5px]">{{ $r['currency']->code }}</td>
                                    @if ($k === 'diff')
                                        <td class="text-end"><x-amount :value="$v['cr']" /></td>
                                        <td class="text-end"><x-amount :value="$v['dr']" /></td>
                                    @else
                                        <td class="text-end num font-bold text-credit">{{ money($v['cr']) }}</td>
                                        <td class="text-end num font-bold text-debit">{{ money($v['dr']) }}</td>
                                    @endif
                                    <td class="text-end"><x-amount :value="$v['bal']" /></td>
                                </tr>
                            @endforeach
                            </tbody>
                            <tfoot><tr>
                                <td class="text-[12px]">≈ USD</td>
                                @if ($k === 'diff')
                                    <td class="text-end"><x-amount :value="$days['usd'][$k]['cr']" /></td>
                                    <td class="text-end"><x-amount :value="$days['usd'][$k]['dr']" /></td>
                                @else
                                    <td class="text-end num text-credit">{{ money($days['usd'][$k]['cr']) }}</td>
                                    <td class="text-end num text-debit">{{ money($days['usd'][$k]['dr']) }}</td>
                                @endif
                                <td class="text-end"><x-amount :value="$days['usd'][$k]['bal']" /></td>
                            </tr></tfoot>
                        </table>
                    @else
                        <p class="px-4 py-6 text-center text-muted text-[13px]">{{ __('Nothing on these days.') }}</p>
                    @endif
                </div>
            @endforeach
        </div>
        <p class="text-[12px] text-muted">{{ __('Credit and debit of customers, sarafs and banks. Balance = credit − debit. In the difference, ↑ means more than the day before, ↓ less.') }}</p>
    </section>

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
