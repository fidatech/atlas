@php
    $cur = $currencies[$currency] ?? null;
    $wa = preg_replace('/\D+/', '', (string) ($account->whatsapp ?: $account->phone));
    $canVoid = auth()->user()->can('transactions.void');
    $canEdit = auth()->user()->can('transactions.edit');
@endphp
<div class="space-y-4" x-data="{ confirmVoid: null, reason: '' }">
    <x-slot:actions>
        @can('accounts.edit')
            @unless ($account->is_system)
                <a href="{{ route('accounts.edit', $account) }}" wire:navigate class="icon-btn w-10 h-10" title="{{ __('Edit account') }}">{!! icon('edit') !!}</a>
            @endunless
        @endcan
    </x-slot:actions>

    {{-- Balances per currency (tap to switch) --}}
    <section class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-2 print:hidden">
        @foreach ($used as $cid)
            @php $v = $balances[$cid] ?? '0'; $c = $currencies[$cid] ?? null; @endphp
            @continue(! $c)
            <button type="button" wire:click="$set('currency', {{ $cid }})"
                    class="card text-start p-3.5 {{ $cid === $currency ? 'ring-2 ring-brand border-brand' : '' }}">
                <div class="flex items-center justify-between text-[12.5px] font-semibold text-muted">
                    <span>{{ $c->name() }}</span>
                    <span class="{{ bccomp($v, '0', 4) > 0 ? 'text-credit' : (bccomp($v, '0', 4) < 0 ? 'text-debit' : '') }}">
                        {{ bccomp($v, '0', 4) > 0 ? __('credit') : (bccomp($v, '0', 4) < 0 ? __('debit') : __('settled')) }}
                    </span>
                </div>
                <x-amount :value="$v" :currency="$c->code" class="text-[19px] lg:text-[21px] font-extrabold block mt-0.5" />
            </button>
        @endforeach
        @if (! $used)
            <div class="card p-4 col-span-full text-muted text-[14px]">{{ __('No transactions on this account yet.') }}</div>
        @endif
    </section>

    {{-- Tools --}}
    <section class="print:hidden space-y-2" x-data="{ dates: {{ $from || $to ? 'true' : 'false' }} }">
        <div class="flex gap-2 items-center">
            @can('transactions.create')
                <a href="{{ route('entries.create', ['account' => $account->id, 'side' => 'credit', 'c' => $currency]) }}" wire:navigate class="btn-credit btn-sm flex-1 sm:flex-none">{!! icon('up', 'w-4 h-4') !!} {{ __('Credit') }}</a>
                <a href="{{ route('entries.create', ['account' => $account->id, 'side' => 'debit', 'c' => $currency]) }}" wire:navigate class="btn-debit btn-sm flex-1 sm:flex-none">{!! icon('down', 'w-4 h-4') !!} {{ __('Debit') }}</a>
            @endcan
            <span class="flex-1 hidden sm:block"></span>
            @if ($wa)
                <a href="https://wa.me/{{ $wa }}?text={{ rawurlencode($share) }}" target="_blank" rel="noopener" class="btn-soft btn-sm px-2.5" title="{{ __('WhatsApp') }}">{!! icon('whatsapp', 'w-[18px] h-[18px]') !!}<span class="hidden sm:inline">{{ __('WhatsApp') }}</span></a>
            @endif
            <x-export-menu :pdf="route('export.statement', ['account' => $account, 'format' => 'pdf', 'c' => $currency, 'from' => $from, 'to' => $to])"
                :excel="route('export.statement', ['account' => $account, 'format' => 'xlsx', 'c' => $currency, 'from' => $from, 'to' => $to])" />
            <button type="button" @click="dates = !dates" class="btn-ghost btn-sm px-2.5" :class="dates && 'ring-2 ring-brand'" title="{{ __('Dates') }}">{!! icon('filter', 'w-[18px] h-[18px]') !!}<span class="hidden sm:inline">{{ __('Dates') }}</span></button>
        </div>
        <div x-cloak x-show="dates" class="flex gap-2 items-end">
            <label class="flex-1 sm:flex-none"><span class="field-label">{{ __('From') }}</span><input type="date" wire:model.live="from" class="input h-10 rounded-[12px] text-[13px] num" dir="ltr"></label>
            <label class="flex-1 sm:flex-none"><span class="field-label">{{ __('To') }}</span><input type="date" wire:model.live="to" class="input h-10 rounded-[12px] text-[13px] num" dir="ltr"></label>
            @if ($from || $to)<button type="button" wire:click="clearDates" class="btn-ghost btn-sm h-10">{!! icon('x', 'w-4 h-4') !!}</button>@endif
        </div>
    </section>

    {{-- Print header --}}
    @php $phones = \App\Models\Setting::list('company_phones') ?: array_filter([setting('company_phone')]); @endphp
    <div class="hidden print:flex items-start gap-4 pb-3 mb-3 border-b-2 border-ink">
        <x-company-badge :name="setting('company_name', tenant('name'))" size="w-16 h-16" text="text-2xl" />
        <div class="flex-1">
            <div class="font-extrabold text-xl">{{ setting('company_name', tenant('name')) }}</div>
            @if (setting('company_address'))<div class="text-[12.5px]">{{ setting('company_address') }}</div>@endif
            <div class="text-[12.5px] num" dir="ltr">{{ implode(' · ', array_filter(array_merge($phones, [setting('company_email')]))) }}</div>
        </div>
        <div class="text-end text-[12.5px]">
            <div class="font-extrabold text-[15px]">{{ __('Account statement') }}</div>
            <div>{{ $account->name }} (#{{ $account->number }})</div>
            <div>{{ $cur?->name() }} · <span class="num">{{ now()->format('Y-m-d H:i') }}</span></div>
        </div>
    </div>

    @if ($statement)
        {{-- Phone: grouped by day --}}
        <section class="lg:hidden space-y-3 print:hidden" wire:loading.class="opacity-60">
            @foreach ($lines->groupBy(fn ($l) => substr($l->posted_at, 0, 10)) as $day => $dayLines)
                <div class="card overflow-hidden">
                    <div class="flex items-center justify-between px-4 py-2 bg-[#F6F9FA] border-b border-divider text-[12.5px]">
                        <span class="font-bold">{{ \Illuminate\Support\Carbon::parse($day)->isToday() ? __('Today') : (\Illuminate\Support\Carbon::parse($day)->isYesterday() ? __('Yesterday') : $day) }}</span>
                        <span class="text-muted">{{ __('Balance') }}: <x-amount :value="$dayLines->first()->balance" :arrow="false" class="text-[12.5px]" /></span>
                    </div>
                    @foreach ($dayLines as $l)
                        @php $credit = bccomp((string) $l->credit, '0', 4) > 0; @endphp
                        <div class="flex gap-3 px-4 py-2.5 border-b border-divider last:border-b-0" x-data="{ menu: false }">
                            <span class="tile-icon w-9 h-9 {{ $credit ? 'bg-credit-soft text-credit' : 'bg-debit-soft text-debit' }} font-extrabold">{{ $credit ? '↑' : '↓' }}</span>
                            <div class="flex-1 min-w-0" @click="menu = !menu">
                                <div class="text-[13.5px] font-semibold leading-snug">{{ $l->description ?: __('tx.'.$l->type) }}</div>
                                <div class="text-[11.5px] text-muted num">#{{ $l->number }} · {{ substr($l->posted_at, 11, 5) }} · {{ __('tx.'.$l->type) }}@if ($creators[$l->transaction_id] ?? null) · {{ $creators[$l->transaction_id] }}@endif</div>
                                <div x-cloak x-show="menu" class="flex flex-wrap gap-2 mt-2">
                                    <a href="{{ route('tx.slip', ['transaction' => $l->transaction_id, 'print' => 1]) }}" target="_blank" rel="noopener" class="btn-ghost btn-sm h-8">{!! icon('print', 'w-4 h-4') !!} {{ __('Slip') }}</a>
                                    @if ($wa)<a href="{{ route('tx.whatsapp', $l->transaction_id) }}" target="_blank" rel="noopener" class="btn-soft btn-sm h-8">{!! icon('whatsapp', 'w-4 h-4') !!}</a>@endif
                                    @if ($canEdit && in_array($l->type, ['deposit', 'withdrawal'], true))
                                        <a href="{{ route('entries.create', ['edit' => $l->transaction_id]) }}" wire:navigate class="btn-ghost btn-sm h-8">{!! icon('edit', 'w-4 h-4') !!} {{ __('Edit') }}</a>
                                    @endif
                                    @if ($canVoid)
                                        <button type="button" @click="confirmVoid = {{ $l->transaction_id }}; reason = ''" class="btn-ghost btn-sm h-8 text-debit">{!! icon('trash', 'w-4 h-4') !!} {{ __('Delete') }}</button>
                                    @endif
                                </div>
                            </div>
                            <div class="text-end shrink-0">
                                <div class="num font-extrabold text-[14px] {{ $credit ? 'text-credit' : 'text-debit' }}">{{ $credit ? '+' : '−' }}{{ money($credit ? $l->credit : $l->debit) }}</div>
                                <div class="num text-[11.5px] text-muted">{{ money($l->balance) }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endforeach
        </section>

        {{-- Desktop and print: table --}}
        <section class="hidden lg:block print:block card overflow-hidden" wire:loading.class="opacity-60">
            <table class="t">
                <thead>
                <tr>
                    <th class="w-[110px]">{{ __('Date') }}</th>
                    <th class="w-[70px]">#</th>
                    <th>{{ __('Description') }}</th>
                    <th class="text-end! w-[140px]">{{ __('Credit') }} ↑</th>
                    <th class="text-end! w-[140px]">{{ __('Debit') }} ↓</th>
                    <th class="text-end! w-[150px]">{{ __('Balance') }}</th>
                    <th class="w-[150px] print:hidden"></th>
                </tr>
                </thead>
                <tbody>
                @foreach ($lines as $l)
                    <tr class="hover:bg-[#F8FAFB] group">
                        <td class="num text-muted whitespace-nowrap">{{ substr($l->posted_at, 0, 10) }}<span class="block text-[11.5px]">{{ substr($l->posted_at, 11, 5) }}</span></td>
                        <td class="num text-muted">{{ $l->number }}</td>
                        <td>
                            <div class="font-semibold">{{ $l->description ?: __('tx.'.$l->type) }}</div>
                            <div class="text-[12px] text-muted">{{ __('tx.'.$l->type) }}@if ($creators[$l->transaction_id] ?? null) · {{ $creators[$l->transaction_id] }}@endif</div>
                        </td>
                        <td class="text-end num font-bold text-credit">{{ bccomp((string) $l->credit, '0', 4) > 0 ? money($l->credit) : '' }}</td>
                        <td class="text-end num font-bold text-debit">{{ bccomp((string) $l->debit, '0', 4) > 0 ? money($l->debit) : '' }}</td>
                        <td class="text-end"><x-amount :value="$l->balance" :arrow="false" /></td>
                        <td class="print:hidden">
                            <div class="flex gap-0.5 justify-end">
                                @if ($wa)<a href="{{ route('tx.whatsapp', $l->transaction_id) }}" target="_blank" rel="noopener" class="act-btn w-8 h-8 text-credit hover:bg-credit-soft" title="{{ __('Send on WhatsApp') }}" aria-label="{{ __('Send on WhatsApp') }} #{{ $l->number }}">{!! icon('whatsapp', 'w-4 h-4') !!}</a>@endif
                                <a href="{{ route('tx.slip', ['transaction' => $l->transaction_id, 'print' => 1]) }}" target="_blank" rel="noopener" class="act-btn w-8 h-8 hover:bg-brand-soft hover:text-brand" title="{{ __('Print slip') }}" aria-label="{{ __('Print slip') }} #{{ $l->number }}">{!! icon('print', 'w-4 h-4') !!}</a>
                                @if ($canEdit && in_array($l->type, ['deposit', 'withdrawal'], true))
                                    <a href="{{ route('entries.create', ['edit' => $l->transaction_id]) }}" wire:navigate class="w-8 h-8 rounded-lg hover:bg-chip flex items-center justify-center text-muted" title="{{ __('Edit') }}">{!! icon('edit', 'w-4 h-4') !!}</a>
                                @endif
                                @if ($canVoid)
                                    <button type="button" @click="confirmVoid = {{ $l->transaction_id }}; reason = ''" class="w-8 h-8 rounded-lg hover:bg-debit-soft flex items-center justify-center text-debit" title="{{ __('Delete') }}">{!! icon('trash', 'w-4 h-4') !!}</button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
                <tfoot>
                <tr>
                    <td colspan="3">{{ $from ? __('Opening balance').': '.money($statement['opening']) : __('Closing balance') }}</td>
                    <td class="text-end num text-credit">{{ money(collect($statement['lines'])->reduce(fn ($c, $l) => bcadd($c, (string) $l->credit, 4), '0')) }}</td>
                    <td class="text-end num text-debit">{{ money(collect($statement['lines'])->reduce(fn ($c, $l) => bcadd($c, (string) $l->debit, 4), '0')) }}</td>
                    <td class="text-end"><x-amount :value="$statement['closing']" :currency="$cur?->code" /></td>
                    <td class="print:hidden"></td>
                </tr>
                </tfoot>
            </table>
        </section>

        @if ($total > $lines->count())
            <div class="text-center print:hidden">
                <button type="button" wire:click="more" class="btn-ghost">{{ __('Show earlier (:n more)', ['n' => $total - $lines->count()]) }}</button>
            </div>
        @endif
        @if (! $total)
            <div class="card px-4 py-10 text-center text-muted">{{ __('No transactions in this period.') }}</div>
        @endif
    @endif

    @if ($footer = setting('statement_footer'))
        <p class="hidden print:block mt-4 text-[12px] text-center">{{ $footer }}</p>
    @endif

    @can('transactions.view_voided')
        <section class="print:hidden">
            <label class="flex items-center gap-2 text-[13px] text-muted"><input type="checkbox" wire:model.live="showVoided" class="w-4 h-4 accent-brand"> {{ __('Show deleted transactions') }}</label>
            @if ($showVoided)
                <div class="card overflow-hidden mt-2">
                    @forelse ($voided as $v)
                        @php $credit = bccomp((string) $v->credit, '0', 4) > 0; @endphp
                        <div class="flex items-center gap-3 px-4 py-2.5 border-b border-divider last:border-b-0">
                            <div class="flex-1 min-w-0">
                                <div class="text-[13.5px] font-semibold line-through text-muted">{{ $v->description ?: __('tx.'.$v->type) }}</div>
                                <div class="text-[11.5px] text-muted num">#{{ $v->number }} · {{ substr($v->posted_at, 0, 16) }}@if ($v->void_reason) · {{ $v->void_reason }}@endif</div>
                            </div>
                            <span class="num font-bold {{ $credit ? 'text-credit' : 'text-debit' }} opacity-70">{{ $credit ? '+' : '−' }}{{ money($credit ? $v->credit : $v->debit) }}</span>
                            @if ($canVoid && ! str_starts_with((string) $v->void_reason, 'edited'))
                                <button type="button" wire:click="restore({{ $v->transaction_id }})" wire:confirm="{{ __('Restore this transaction?') }}" class="btn-ghost btn-sm h-8">{!! icon('undo', 'w-4 h-4') !!} {{ __('Restore') }}</button>
                            @endif
                        </div>
                    @empty
                        <div class="px-4 py-6 text-center text-muted text-[13px]">{{ __('No deleted transactions.') }}</div>
                    @endforelse
                </div>
            @endif
        </section>
    @endcan

    {{-- Delete confirmation --}}
    <div x-cloak x-show="confirmVoid" class="fixed inset-0 z-50 bg-ink/40 flex items-end sm:items-center justify-center p-3" @keydown.escape.window="confirmVoid = null">
        <div class="card w-full max-w-[420px] p-5 space-y-4" @click.outside="confirmVoid = null">
            <div class="flex items-center gap-3"><x-tone-icon icon="trash" tone="debit" /><div class="font-extrabold text-[16px]">{{ __('Delete this transaction?') }}</div></div>
            <p class="text-[13.5px] text-muted">{{ __('It is removed from all balances but kept in the history. Other users are notified.') }}</p>
            <input x-model="reason" class="input" placeholder="{{ __('Reason (optional)') }}">
            <div class="flex gap-2">
                <button type="button" class="btn-debit flex-1" @click="$wire.void(confirmVoid, reason); confirmVoid = null">{{ __('Delete') }}</button>
                <button type="button" class="btn-ghost flex-1" @click="confirmVoid = null">{{ __('Cancel') }}</button>
            </div>
        </div>
    </div>
</div>
