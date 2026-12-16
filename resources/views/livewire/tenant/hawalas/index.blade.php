@php
    $tabs = ['pending' => __('Pending hawalas'), 'out' => __('Outgoing hawalas'), 'all' => __('All hawalas')];
    $today = now()->toDateString();
    $quick = $from === $today && $to === $today ? 'today' : ($from === '' && $to === '' ? 'all' : '');
    $statusTone = ['pending' => 'bg-accent/15 text-accent-ink', 'paid' => 'bg-credit-soft text-credit-ink', 'cancelled' => 'bg-chip text-muted'];
@endphp
<div class="space-y-3 lg:space-y-4">
    <x-slot:actions>
        @can('hawalas.create')
            <a href="{{ route('hawalas.create') }}" wire:navigate class="btn-brand h-10">{!! icon('plus') !!} <span class="hidden sm:inline">{{ __('New hawala') }}</span></a>
        @endcan
    </x-slot:actions>

    {{-- the three lists --}}
    <div class="seg overflow-x-auto lg:w-fit" role="tablist">
        @foreach ($tabs as $k => $label)
            <button type="button" wire:click="show('{{ $k }}')" class="seg-item lg:px-5" role="tab" aria-selected="{{ $tab === $k ? 'true' : 'false' }}">{{ $label }}
                @if ($k === 'pending')<span class="ms-1.5 chip h-5 px-1.5 num {{ $pending ? 'bg-accent text-ink' : 'bg-chip text-muted' }}">{{ $pending }}</span>@endif
            </button>
        @endforeach
    </div>

    {{-- filters: dates, currency, saraf --}}
    <section class="card p-3 print:hidden" aria-label="{{ __('Filters') }}">
        <div class="grid grid-cols-2 lg:grid-cols-[auto_auto_150px_minmax(0,1fr)_minmax(0,1.2fr)] gap-2.5 items-end">
            <div class="max-lg:col-span-2"><span class="field-label">{{ __('From date') }}</span><x-date-input model="from" live class="w-full" /></div>
            <div class="max-lg:col-span-2"><span class="field-label">{{ __('To date') }}</span><x-date-input model="to" live class="w-full" /></div>
            <label><span class="field-label">{{ __('Currency') }}</span>
                <select wire:model.live="currency" class="select num"><option value="">{{ __('All') }}</option>@foreach ($currencies as $c)<option value="{{ $c->id }}">{{ $c->code }}</option>@endforeach</select></label>
            <label><span class="field-label">{{ __('Saraf') }}</span>
                <select wire:model.live="saraf" class="select"><option value="">{{ __('All') }}</option>@foreach ($sarafs as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select></label>
            <label class="col-span-2 lg:col-span-1 relative"><span class="field-label">{{ __('Search') }}</span>
                <input type="search" wire:model.live.debounce.400ms="q" class="input ps-10" placeholder="{{ __('Number, sender or receiver') }}">
                <span class="absolute bottom-0 h-[40px] max-lg:h-[46px] start-3 flex items-center text-muted pointer-events-none">{!! icon('search', 'w-[18px] h-[18px]') !!}</span></label>
        </div>
        <div class="flex flex-wrap items-center gap-1.5 mt-2.5">
            @foreach (['today' => __('Today'), 'yesterday' => __('Yesterday'), 'week' => __('7 days'), 'month' => __('This month'), 'all' => __('All dates')] as $k => $label)
                <button type="button" wire:click="period('{{ $k }}')" class="chip h-7 px-2.5 border {{ $quick === $k ? 'bg-brand text-white border-brand' : 'bg-white border-line text-ink hover:border-brand/50' }}">{{ $label }}</button>
            @endforeach
            @if ($filtered)<button type="button" wire:click="clearFilters" class="chip h-7 px-2.5 text-debit hover:bg-debit-soft ms-auto">{!! icon('x', 'w-3.5 h-3.5') !!} {{ __('Clear filters') }}</button>@endif
        </div>
    </section>

    {{-- totals of what is listed --}}
    @if ($totals->isNotEmpty())
        <div class="flex flex-wrap gap-2">
            @foreach ($totals as $t)
                <div class="card px-3.5 py-2 flex items-center gap-3">
                    <span class="num font-extrabold text-[13px] text-brand">{{ $t['currency']->code }}</span>
                    @if ($t['in'])<span class="text-[12.5px]"><span class="text-muted">{{ __('Incoming') }}</span> <b class="num">{{ money($t['in']->total, 0) }}</b> <span class="num text-muted text-[11px]">({{ $t['in']->n }})</span></span>@endif
                    @if ($t['out'])<span class="text-[12.5px]"><span class="text-muted">{{ __('Outgoing') }}</span> <b class="num">{{ money($t['out']->total, 0) }}</b> <span class="num text-muted text-[11px]">({{ $t['out']->n }})</span></span>@endif
                </div>
            @endforeach
        </div>
    @endif

    <section class="card overflow-hidden" wire:loading.class="opacity-60">
        @if ($hawalas->isEmpty())
            <div class="px-4 py-14 text-center">
                <div class="text-muted text-[14px]">{{ $tab === 'pending' ? __('Nothing waiting. All clear.') : __('No hawalas for these filters.') }}</div>
                @if ($tab !== 'pending' && $quick === 'today')<button type="button" wire:click="period('all')" class="btn-ghost btn-sm mt-3">{{ __('Show all dates') }}</button>@endif
            </div>
        @else
            <div class="overflow-x-auto max-lg:hidden">
                <table class="t">
                    <thead><tr>
                        <th class="w-[84px]">{{ __('Number') }}</th><th>{{ __('Date') }}</th><th>{{ __('Kind') }}</th><th>{{ __('Sender') }}</th><th>{{ __('Receiver') }}</th><th>{{ __('Saraf') }}</th>
                        <th class="text-end">{{ __('Amount') }}</th><th class="text-end">{{ __('Commission') }}</th><th>{{ __('Status') }}</th><th class="w-[150px] print:hidden"></th>
                    </tr></thead>
                    <tbody>
                        @foreach ($hawalas as $h)
                            @php $in = $h->direction === 'in'; $dead = $h->status === 'cancelled'; @endphp
                            <tr wire:key="h-{{ $h->id }}" class="hover:bg-[#F8FAFB] {{ $dead ? 'opacity-55' : '' }}">
                                <td class="num font-bold">{{ $h->number ? '#'.$h->number : '—' }}</td>
                                <td class="num whitespace-nowrap" dir="ltr">{{ $h->posted_at->cal() }} <span class="text-muted text-[12px]">{{ $h->posted_at->format('H:i') }}</span></td>
                                <td><span class="chip whitespace-nowrap {{ $in ? 'bg-brand-soft text-brand' : 'bg-[#FBF1DD] text-accent-ink' }}">{{ $in ? '↓ '.__('Incoming') : '↑ '.__('Outgoing') }}</span></td>
                                <td>{{ $h->sender_name ?: '—' }}@if ($h->origin)<span class="block text-[12px] text-muted">{{ $h->origin }}</span>@endif</td>
                                <td class="font-bold {{ $dead ? 'line-through' : '' }}">{{ $h->receiver_name ?: '—' }}
                                    @if ($h->receiver_phone || $h->destination)<span class="block text-[12px] text-muted font-normal"><span class="num" dir="ltr">{{ $h->receiver_phone }}</span>@if ($h->receiver_phone && $h->destination) · @endif{{ $h->destination }}</span>@endif</td>
                                <td>@if ($h->partner)<a href="{{ route('accounts.show', $h->partner) }}" wire:navigate class="hover:text-brand">{{ $h->partner->name }}</a>@endif</td>
                                <td class="text-end num font-extrabold whitespace-nowrap {{ $in ? 'text-brand' : 'text-accent-ink' }}">{{ money($h->amount) }} <span class="text-[11px]">{{ $h->currency->code }}</span></td>
                                <td class="text-end num text-muted">{{ bccomp((string) $h->commission, '0', 4) > 0 ? money($h->commission) : '' }}</td>
                                <td><span class="chip whitespace-nowrap {{ $statusTone[$h->status] ?? 'bg-chip text-muted' }}">{{ __('hawala.'.$h->status) }}</span></td>
                                <td class="print:hidden">
                                    <div class="flex justify-end items-center gap-1 -my-1">
                                        @if ($h->status === 'pending') @can('hawalas.pay')
                                            <button type="button" wire:click="startPay({{ $h->id }})" class="btn-credit btn-sm h-8">{!! icon('check', 'w-3.5 h-3.5') !!} {{ $in ? __('Pay') : __('Confirm') }}</button>
                                        @endcan @endif
                                        @if ($h->status === 'pending' || ($h->status === 'paid' && ! $in)) @can('hawalas.cancel')
                                            <button type="button" wire:click="cancel({{ $h->id }})" wire:confirm="{{ __('Cancel this hawala?') }}" class="act-btn hover:text-debit hover:bg-debit-soft" title="{{ __('Cancel hawala') }}" aria-label="{{ __('Cancel hawala') }} {{ $h->number }}">{!! icon('x', 'w-4 h-4') !!}</button>
                                        @endcan @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- phones: one card per hawala --}}
            <div class="lg:hidden divide-y divide-divider">
                @foreach ($hawalas as $h)
                    @php $in = $h->direction === 'in'; $dead = $h->status === 'cancelled'; @endphp
                    <div class="p-3.5 {{ $dead ? 'opacity-55' : '' }}" wire:key="hm-{{ $h->id }}">
                        <div class="flex items-start gap-3">
                            <x-tone-icon :icon="$in ? 'down' : 'up'" :tone="$in ? 'brand' : 'accent'" />
                            <div class="flex-1 min-w-0">
                                <div class="font-bold text-[14px] truncate">@if ($h->number)<span class="num">#{{ $h->number }}</span> · @endif{{ $h->receiver_name ?: '—' }}</div>
                                <div class="text-[12.5px] text-muted truncate">{{ $in ? __('From') : __('Via') }} {{ $h->partner?->name }}@if ($h->sender_name) · {{ __('Sender') }}: {{ $h->sender_name }}@endif</div>
                                <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                    <span class="chip h-5 text-[11px] {{ $statusTone[$h->status] ?? '' }}">{{ __('hawala.'.$h->status) }}</span>
                                    <span class="text-[11.5px] text-muted num" dir="ltr">{{ $h->posted_at->cal(true) }}</span>
                                </div>
                            </div>
                            <div class="text-end shrink-0">
                                <div class="num font-extrabold text-[15px] {{ $in ? 'text-brand' : 'text-accent-ink' }}">{{ money($h->amount) }} <span class="text-[11px]">{{ $h->currency->code }}</span></div>
                                <div class="flex gap-1 justify-end mt-1.5">
                                    @if ($h->status === 'pending') @can('hawalas.pay')
                                        <button type="button" wire:click="startPay({{ $h->id }})" class="btn-credit btn-sm h-8">{{ $in ? __('Pay') : __('Confirm') }}</button>
                                    @endcan @endif
                                    @if ($h->status === 'pending' || ($h->status === 'paid' && ! $in)) @can('hawalas.cancel')
                                        <button type="button" wire:click="cancel({{ $h->id }})" wire:confirm="{{ __('Cancel this hawala?') }}" class="btn-ghost btn-sm h-8 w-8 px-0" aria-label="{{ __('Cancel hawala') }}">{!! icon('x', 'w-4 h-4') !!}</button>
                                    @endcan @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
    <div class="flex justify-end">{{ $hawalas->onEachSide(1)->links('components.pager') }}</div>

    @if ($paying)
        <div class="fixed inset-0 z-50 bg-ink/40 flex items-end sm:items-center justify-center p-3">
            <div class="card w-full max-w-[440px] p-5 space-y-4">
                <div class="flex items-center gap-3">
                    <x-tone-icon icon="check" tone="credit" />
                    <div>
                        <div class="font-extrabold text-[16px]">{{ $paying->direction === 'in' ? __('Pay hawala') : __('Confirm hawala was paid') }}</div>
                        <div class="text-[13px] text-muted">{{ $paying->receiver_name }} · <span class="num font-bold">{{ money($paying->amount) }} {{ $paying->currency->code }}</span></div>
                    </div>
                </div>
                @if ($paying->direction === 'in')
                    <div class="seg">
                        <button type="button" wire:click="$set('payFunding', 'cash')" class="seg-item" aria-pressed="{{ $payFunding === 'cash' ? 'true' : 'false' }}">{{ __('Paid in cash') }}</button>
                        <button type="button" wire:click="$set('payFunding', 'account')" class="seg-item" aria-pressed="{{ $payFunding === 'account' ? 'true' : 'false' }}">{{ __('To an account') }}</button>
                    </div>
                    @if ($payFunding === 'account')
                        <div wire:key="pa-{{ $payAccountId ?? 'none' }}"><x-account-picker wire:model.live="payAccountId" :selected="$payAccount" :label="__('Credit this account')" /></div>
                    @endif
                    <p class="text-[12.5px] text-muted">{{ __(':partner is debited :amount (plus commission, if any).', ['partner' => $paying->partner->name, 'amount' => money($paying->amount).' '.$paying->currency->code]) }}</p>
                @else
                    <p class="text-[13px] text-muted">{{ __('The money was already booked when the hawala was sent; this only marks it as delivered.') }}</p>
                @endif
                @error('pay')<p class="error">{{ $message }}</p>@enderror
                <div class="flex gap-2">
                    <button type="button" wire:click="pay" class="btn-credit flex-1" wire:loading.attr="disabled">{{ __('Confirm') }}</button>
                    <button type="button" wire:click="$set('payId', null)" class="btn-ghost flex-1">{{ __('Cancel') }}</button>
                </div>
            </div>
        </div>
    @endif
</div>
