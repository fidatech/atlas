@php
    $tone = fn ($v) => bccomp((string) $v, '0', 2) > 0 ? 'text-credit' : (bccomp((string) $v, '0', 2) < 0 ? 'text-debit' : 'text-muted');
    $sign = bccomp($net, '0', 2);
    $q = array_filter(['date' => $day]);
@endphp
<div class="space-y-3 lg:space-y-4">
    <div class="flex flex-wrap items-center gap-2 print:hidden">
        <label class="flex items-center gap-2"><span class="text-[13px] font-bold text-muted">{{ __('As of') }}</span><x-date-input model="date" live class="w-auto" /></label>
        @if ($day)<button type="button" wire:click="$set('date', '')" class="btn-ghost btn-sm">{{ __('Now') }}</button>@endif
        <span class="ms-auto"><x-export-menu :pdf="route('export.balance-sheet', ['format' => 'pdf'] + $q)" :excel="route('export.balance-sheet', ['format' => 'xlsx'] + $q)" /></span>
    </div>

    {{-- the one final figure --}}
    <section class="rounded-[22px] p-5 text-white {{ $sign < 0 ? 'bg-debit' : ($sign > 0 ? 'bg-credit' : 'bg-brand') }}" wire:loading.class="opacity-60" aria-live="polite">
        <div class="text-[13px] text-white/85 font-semibold">{{ __('Final balance in dollars') }} · {{ $day ? cal_date($day) : __('Now') }}</div>
        <div class="num font-extrabold text-[34px] leading-tight mt-1" dir="ltr">{{ $sign < 0 ? '−' : ($sign > 0 ? '+' : '') }}{{ money(ltrim($net, '-')) }} <span class="text-[16px] opacity-85">USD</span></div>
        <div class="text-[13px] text-white/90 mt-1">{{ $sign < 0 ? __('Negative: the Sarafi owes more than it has.') : ($sign > 0 ? __('Positive: the Sarafi has more than it owes.') : __('Even: what it has equals what it owes.')) }}</div>
    </section>

    <section class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 lg:gap-3" wire:loading.class="opacity-60">
        @foreach ([[__('Cash in the till'), $cash, ''], [__('Owed to us'), $owed, 'text-debit'], [__('We owe'), $owe, 'text-credit'], [__('Accounts only (without cash)'), $accounts, $tone($accounts)]] as [$t, $v, $cls])
            <div class="card p-3.5"><div class="text-[12px] text-muted font-semibold">{{ $t }}</div>
                <div class="num font-extrabold text-[19px] mt-0.5 {{ $cls }}" dir="ltr">{{ money($v) }} <span class="text-[11.5px] text-muted font-bold">USD</span></div></div>
        @endforeach
    </section>

    <section class="card overflow-hidden" wire:loading.class="opacity-60">
        <div class="card-header py-3!"><div><h2 class="card-title">{{ __('Balance of each currency') }}</h2>
            <p class="card-subtitle">{{ __('Balance = cash + owed to us − we owe. The dollar value uses today\'s rates.') }}</p></div></div>
        @if ($rows->isEmpty())
            <div class="px-4 py-14 text-center text-muted">{{ __('Nothing has been entered yet.') }}</div>
        @else
            <div class="overflow-x-auto">
                <table class="t min-w-[720px]">
                    <thead><tr><th>{{ __('Currency') }}</th><th class="text-end">{{ __('Cash in the till') }}</th><th class="text-end">{{ __('Owed to us') }}</th><th class="text-end">{{ __('We owe') }}</th>
                        <th class="text-end">{{ __('Balance') }}</th><th class="text-end">{{ __('Rate') }}</th><th class="text-end">{{ __('Balance') }} USD</th></tr></thead>
                    <tbody>
                        @foreach ($rows as $r)
                            <tr class="hover:bg-[#F8FAFB]">
                                <td><span class="font-bold">{{ $r['currency']->name() }}</span> <span class="text-muted num text-[12px]">{{ $r['currency']->code }}</span></td>
                                <td class="text-end num font-bold {{ bccomp($r['cash'], '0', 4) < 0 ? 'text-debit' : '' }}" dir="ltr">{{ bccomp($r['cash'], '0', 4) ? money($r['cash']) : '-' }}</td>
                                <td class="text-end num font-bold text-debit" dir="ltr">{{ bccomp($r['owed'], '0', 4) ? money($r['owed']) : '-' }}</td>
                                <td class="text-end num font-bold text-credit" dir="ltr">{{ bccomp($r['owe'], '0', 4) ? money($r['owe']) : '-' }}</td>
                                <td class="text-end num font-extrabold {{ $tone($r['net']) }}" dir="ltr">{{ money($r['net']) }}</td>
                                <td class="text-end num text-muted" dir="ltr">{{ rtrim(rtrim(number_format((float) $r['currency']->rate_to_usd, 4), '0'), '.') }}</td>
                                <td class="text-end num font-extrabold {{ $tone($r['usd']) }}" dir="ltr">{{ money($r['usd']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot><tr class="font-extrabold bg-[#F6F9FA]">
                        <td>{{ __('Total') }} USD</td>
                        <td class="text-end num" dir="ltr">{{ money($cash) }}</td><td class="text-end num text-debit" dir="ltr">{{ money($owed) }}</td><td class="text-end num text-credit" dir="ltr">{{ money($owe) }}</td>
                        <td></td><td></td><td class="text-end num text-[15.5px] {{ $tone($net) }}" dir="ltr">{{ money($net) }}</td>
                    </tr></tfoot>
                </table>
            </div>
        @endif
    </section>

    <section class="card overflow-hidden" wire:loading.class="opacity-60">
        <div class="card-header py-3!"><h2 class="card-title">{{ __('By kind of account, in dollars') }}</h2></div>
        <div class="grid grid-cols-2 lg:grid-cols-4 divide-x divide-divider rtl:divide-x-reverse">
            @foreach (['cash' => __('Cash'), 'customer' => __('Customers'), 'saraf' => __('Sarafs'), 'bank' => __('Banks')] as $k => $t)
                <div class="p-4"><div class="text-[12px] text-muted font-semibold">{{ $t }}</div>
                    <div class="num font-extrabold text-[18px] mt-0.5 {{ $tone($types[$k]) }}" dir="ltr">{{ money($types[$k]) }}</div>
                    <div class="text-[11.5px] text-muted">{{ bccomp($types[$k], '0', 2) < 0 ? __('we owe them') : (bccomp($types[$k], '0', 2) > 0 ? ($k === 'cash' ? __('in hand') : __('they owe us')) : '') }}</div></div>
            @endforeach
        </div>
    </section>
</div>
