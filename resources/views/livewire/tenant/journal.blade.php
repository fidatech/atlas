<div class="space-y-3">
    <div class="grid grid-cols-2 sm:grid-cols-[1fr_150px_150px_150px] gap-2 print:hidden">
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
    @php $ex = array_filter(['q' => $q, 'type' => $type, 'user' => $user, 'date' => $date, 'status' => $status === 'voided' ? 'voided' : null]); @endphp
    <div class="flex flex-wrap items-center justify-between gap-2 print:hidden">
        @if ($canVoided)
            <div class="seg w-full sm:w-[300px]">
                <button type="button" wire:click="$set('status', 'posted')" class="seg-item" aria-pressed="{{ $status === 'posted' ? 'true' : 'false' }}">{{ __('Active') }}</button>
                <button type="button" wire:click="$set('status', 'voided')" class="seg-item" aria-pressed="{{ $status === 'voided' ? 'true' : 'false' }}">{{ __('Deleted') }}</button>
            </div>
        @else
            <span></span>
        @endif
        <x-export-menu :pdf="route('export.journal', ['format' => 'pdf'] + $ex)" :excel="route('export.journal', ['format' => 'xlsx'] + $ex)" />
    </div>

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
                <div class="flex items-center gap-0.5 pe-2 border-b border-divider print:hidden">
                    @if ($tx->status === 'posted' && \App\Support\WhatsApp::accountOf($tx))
                        <a href="{{ route('tx.whatsapp', $tx) }}" target="_blank" rel="noopener" class="act-btn text-credit hover:bg-credit-soft" title="{{ __('Send on WhatsApp') }}" aria-label="{{ __('Send on WhatsApp') }} #{{ $tx->number }}">{!! icon('whatsapp', 'w-4 h-4') !!}</a>
                    @else
                        <span class="act-btn max-sm:hidden" aria-hidden="true"></span>
                    @endif
                    <a href="{{ route('tx.slip', ['transaction' => $tx, 'print' => 1]) }}" target="_blank" rel="noopener" class="act-btn hover:text-brand hover:bg-brand-soft" title="{{ __('Print slip') }}" aria-label="{{ __('Print slip') }} #{{ $tx->number }}">{!! icon('print', 'w-4 h-4') !!}</a>
                    @can('transactions.void')
                        @if ($tx->status === 'posted')
                            <button type="button" wire:click="void({{ $tx->id }})" wire:confirm="{{ __('Delete transaction #:n? Other users will be notified.', ['n' => $tx->number]) }}" class="act-btn hover:text-debit hover:bg-debit-soft" title="{{ __('Delete') }}" aria-label="{{ __('Delete') }} #{{ $tx->number }}">{!! icon('trash', 'w-4 h-4') !!}</button>
                        @elseif (! str_starts_with((string) $tx->void_reason, 'edited'))
                            <button type="button" wire:click="restore({{ $tx->id }})" class="act-btn hover:text-credit hover:bg-credit-soft" title="{{ __('Restore') }}" aria-label="{{ __('Restore') }} #{{ $tx->number }}">{!! icon('undo', 'w-4 h-4') !!}</button>
                        @endif
                    @endcan
                </div>
            </div>
        @empty
            <div class="px-4 py-12 text-center text-muted">{{ __('No transactions found.') }}</div>
        @endforelse
    </div>
    <div class="flex justify-end">{{ $txs->onEachSide(1)->links('components.pager') }}</div>
</div>
