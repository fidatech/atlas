@php
    $cur = $currencies->firstWhere('id', $currencyId);
    $tone = $mode === 'transfer' ? 'brand' : $side;                       // colour of the open form
    $tones = [
        'credit' => ['head' => 'from-[#126A33] to-[#1E9A4E]', 'soft' => 'bg-[#F0F9F3] border-credit/30', 'text' => 'text-credit', 'btn' => 'btn-credit', 'ring' => 'focus:border-credit!', 'icon' => 'arrow-up',
            'title' => __('Credit'), 'sub' => __('Credit: the customer gives money, we owe them more.')],
        'debit' => ['head' => 'from-[#B91C1C] to-[#EF4444]', 'soft' => 'bg-[#FEF2F2] border-debit/30', 'text' => 'text-debit', 'btn' => 'btn-debit', 'ring' => 'focus:border-debit!', 'icon' => 'arrow-down',
            'title' => __('Debit'), 'sub' => __('Debit: the customer takes money, they owe us more.')],
        'brand' => ['head' => 'from-[#0B3D4C] to-[#16657C]', 'soft' => 'bg-brand-soft border-brand/25', 'text' => 'text-brand', 'btn' => 'btn-brand', 'ring' => 'focus:border-brand!', 'icon' => 'right-left',
            'title' => __('Transfer'), 'sub' => __('Move a balance from one account to another.')],
    ];
    $t = $tones[$tone];
    $counts = $today->countBy('type');
@endphp
<div class="space-y-4 lg:space-y-5">
    {{-- the four forms --}}
    @can('transactions.create')
        <section class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 lg:gap-3 print:hidden">
            @foreach ([['credit', 'arrow-up', __('Credit'), __('Customer gives money'), 'bg-credit hover:bg-[#126A33] shadow-[0_8px_18px_-8px_rgba(21,128,61,.7)]'],
                       ['debit', 'arrow-down', __('Debit'), __('Customer takes money'), 'bg-debit hover:bg-[#B91C1C] shadow-[0_8px_18px_-8px_rgba(220,38,38,.7)]'],
                       ['transfer', 'right-left', __('Transfer'), __('Account to account'), 'bg-brand hover:bg-[#0B3D4C] shadow-[0_8px_18px_-8px_rgba(14,74,92,.7)]'],
                       ['multi', 'plus', __('Multiple entries'), __('Many rows at once'), 'bg-[#B97A14] hover:bg-[#A06910] shadow-[0_8px_18px_-8px_rgba(185,122,20,.7)]']] as [$what, $ic, $label, $hint, $cls])
                <button type="button" wire:click="open('{{ $what }}')" class="tx-open {{ $cls }}" aria-haspopup="dialog">
                    <span class="w-10 h-10 rounded-[11px] bg-white/18 flex items-center justify-center shrink-0">{!! fa($ic) !!}</span>
                    <span class="min-w-0 text-start">
                        <span class="block font-extrabold text-[15px] leading-tight">{{ $label }}</span>
                        <span class="block text-[11.5px] text-white/80 truncate">{{ $hint }}</span>
                    </span>
                    <span wire:loading wire:target="open('{{ $what }}')" class="ms-auto w-4 h-4 rounded-full border-2 border-white border-t-transparent animate-spin"></span>
                </button>
            @endforeach
        </section>
    @endcan

    @if ($last)
        <div class="card p-3.5 bg-credit-soft border-[#CFE3D6] flex flex-wrap items-center gap-x-4 gap-y-2 print:hidden">
            <span class="flex items-center gap-2 font-bold text-credit-ink">{!! icon('check') !!} {{ __('Saved as #:n.', ['n' => $last['number']]) }}</span>
            <a href="{{ route('accounts.show', ['account' => $last['account'], 'c' => $last['currency']]) }}" wire:navigate class="text-[13px] font-bold text-brand">{{ $last['name'] }} — {{ __('Open statement') }}</a>
            <span class="flex gap-2 ms-auto">
                <a href="{{ route('tx.slip', ['transaction' => $last['id'], 'print' => 1]) }}" target="_blank" rel="noopener" class="btn-ghost btn-sm">{!! icon('print', 'w-4 h-4') !!} {{ __('Print slip') }}</a>
                @if ($last['wa'] ?? false)<a href="{{ route('tx.whatsapp', $last['id']) }}" target="_blank" rel="noopener" class="btn-soft btn-sm">{!! icon('whatsapp', 'w-4 h-4') !!} {{ __('Send on WhatsApp') }}</a>@endif
            </span>
        </div>
    @endif

    {{-- today's transactions --}}
    <section class="card overflow-hidden">
        <div class="card-header flex-wrap gap-y-2">
            <div>
                <h2 class="card-title">{{ __('Today\'s transactions') }} <span class="num text-muted text-[13px] font-semibold">({{ $today->count() }})</span></h2>
                <p class="card-subtitle">{{ now()->translatedFormat('l') }} · {{ \App\Support\Cal::long(now()) }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-1.5">
                @foreach ($counts as $type => $n)
                    <span class="chip bg-page text-ink border border-line">{{ __('tx.'.$type) }} <b class="num">{{ $n }}</b></span>
                @endforeach
                @can('accounts.view')<a href="{{ route('journal') }}" wire:navigate class="btn-ghost btn-sm ms-1">{!! fa('book') !!} {{ __('Journal') }}</a>@endcan
            </div>
        </div>

        @if ($today->isEmpty())
            <div class="px-4 py-14 text-center text-muted text-[14px]">{{ __('Nothing recorded today yet.') }}</div>
        @else
            <div class="overflow-x-auto max-lg:hidden">
                <table class="t">
                    <thead><tr>
                        <th class="w-[70px]">#</th><th class="w-[64px]">{{ __('Time') }}</th><th>{{ __('Account') }}</th><th>{{ __('Type') }}</th><th>{{ __('Description') }}</th>
                        <th class="text-end">{{ __('Credit') }}</th><th class="text-end">{{ __('Debit') }}</th><th>{{ __('User') }}</th><th class="w-[120px] print:hidden"></th>
                    </tr></thead>
                    <tbody>
                        @foreach ($today as $tx)
                            @php $s = $tx->summary(); $isCr = $s['side'] === 'credit'; $simple = in_array($tx->type, ['deposit', 'withdrawal'], true) && $tx->lines->count() === 2; @endphp
                            <tr wire:key="t-{{ $tx->id }}" class="hover:bg-[#F8FAFB]">
                                <td class="num text-muted">{{ $tx->number }}</td>
                                <td class="num" dir="ltr">{{ $tx->posted_at->format('H:i') }}</td>
                                <td class="font-bold">
                                    @if ($s['account'] && ! $s['account']->is_system)
                                        <a href="{{ route('accounts.show', $s['account']) }}" wire:navigate class="hover:text-brand">{{ $s['account']->name }}</a>
                                    @else
                                        {{ $s['account']?->name ?? '—' }}
                                    @endif
                                    @if ($s['other'])<span class="text-muted font-semibold"> → {{ $s['other']->name }}</span>@endif
                                </td>
                                <td><span class="chip whitespace-nowrap {{ $tx->type === 'deposit' ? 'bg-credit-soft text-credit-ink' : (in_array($tx->type, ['withdrawal', 'expense'], true) ? 'bg-debit-soft text-debit-ink' : 'bg-brand-soft text-brand') }}">{{ __('tx.'.$tx->type) }}</span></td>
                                <td class="text-muted max-w-[260px] truncate">{{ $tx->description }}</td>
                                @if ($s['pair'])
                                    <td class="text-end num font-extrabold text-credit">{{ money($s['pair']['in']) }} <span class="text-[11px]">{{ $s['pair']['in_currency'] }}</span></td>
                                    <td class="text-end num font-extrabold text-debit">{{ money($s['pair']['out']) }} <span class="text-[11px]">{{ $s['pair']['out_currency'] }}</span></td>
                                @else
                                    <td class="text-end num font-extrabold text-credit">@if ($isCr){{ money($s['amount']) }} <span class="text-[11px]">{{ $s['currency'] }}</span>@endif</td>
                                    <td class="text-end num font-extrabold text-debit">@if (! $isCr){{ money($s['amount']) }} <span class="text-[11px]">{{ $s['currency'] }}</span>@endif</td>
                                @endif
                                <td class="text-muted text-[12.5px] whitespace-nowrap">{{ $tx->creator?->name }}</td>
                                <td class="print:hidden">
                                    <div class="flex justify-end gap-0.5 -my-1.5">
                                        @if (\App\Support\WhatsApp::accountOf($tx))
                                            <a href="{{ route('tx.whatsapp', $tx) }}" target="_blank" rel="noopener" class="act-btn text-credit hover:bg-credit-soft" title="{{ __('Send on WhatsApp') }}" aria-label="{{ __('Send on WhatsApp') }} #{{ $tx->number }}">{!! icon('whatsapp', 'w-4 h-4') !!}</a>
                                        @endif
                                        <a href="{{ route('tx.slip', ['transaction' => $tx, 'print' => 1]) }}" target="_blank" rel="noopener" class="act-btn hover:text-brand hover:bg-brand-soft" title="{{ __('Print slip') }}" aria-label="{{ __('Print slip') }} #{{ $tx->number }}">{!! icon('print', 'w-4 h-4') !!}</a>
                                        @if ($simple) @can('transactions.edit')
                                            <a href="{{ route('entries.create', ['edit' => $tx->id]) }}" wire:navigate class="act-btn hover:text-brand hover:bg-brand-soft" title="{{ __('Edit') }}" aria-label="{{ __('Edit') }} #{{ $tx->number }}">{!! icon('edit', 'w-4 h-4') !!}</a>
                                        @endcan @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="lg:hidden">
                @foreach ($today as $tx)
                    <div class="flex items-stretch" wire:key="m-{{ $tx->id }}">
                        <div class="flex-1 min-w-0"><x-tx-row :tx="$tx" /></div>
                        <div class="flex items-center pe-1.5 border-b border-divider">
                            <a href="{{ route('tx.slip', ['transaction' => $tx, 'print' => 1]) }}" target="_blank" rel="noopener" class="act-btn" aria-label="{{ __('Print slip') }} #{{ $tx->number }}">{!! icon('print', 'w-4 h-4') !!}</a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    {{-- credit, debit, transfer: one dialog in the colour of the entry --}}
    @if (in_array($modal, ['entry', 'transfer'], true))
        @teleport('body')
            <div class="fixed inset-0 z-[70] flex items-end sm:items-center justify-center p-0 sm:p-4" role="dialog" aria-modal="true" aria-labelledby="entry-title" @keydown.escape.window="$wire.close()">
                <div class="absolute inset-0 bg-ink/50" wire:click="close"></div>
                <form wire:submit="save" class="relative w-full sm:max-w-[560px] max-h-[94dvh] flex flex-col bg-white rounded-t-[18px] sm:rounded-[16px] shadow-[0_20px_50px_rgba(18,28,45,.28)] overflow-hidden">
                    <div class="bg-gradient-to-br {{ $t['head'] }} text-white px-5 py-4 flex items-center gap-3.5 relative overflow-hidden">
                        <svg class="absolute -top-10 -end-8 w-36 h-36 opacity-[.14]" viewBox="0 0 100 100" aria-hidden="true"><circle cx="50" cy="50" r="40" fill="none" stroke="#fff" stroke-width="14"/></svg>
                        <span class="w-12 h-12 rounded-[13px] bg-white/18 flex items-center justify-center shrink-0 text-[18px]">{!! fa($t['icon']) !!}</span>
                        <div class="flex-1 min-w-0 relative">
                            <h2 id="entry-title" class="font-extrabold text-[18px] leading-tight">{{ $editId ? __('Edit entry') : $t['title'] }}</h2>
                            <p class="text-[12.5px] text-white/85">{{ $t['sub'] }}</p>
                        </div>
                        <button type="button" wire:click="close" class="relative w-9 h-9 rounded-[10px] bg-white/15 hover:bg-white/25 flex items-center justify-center" aria-label="{{ __('Close') }}">{!! icon('x', 'w-4 h-4') !!}</button>
                    </div>

                    <div class="overflow-y-auto p-5 space-y-4">
                        {{-- correcting a saved entry may also change its side --}}
                        @if ($mode === 'entry' && $editId)
                            <div class="grid grid-cols-2 gap-2.5">
                                <button type="button" wire:click="$set('side', 'credit')" aria-pressed="{{ $side === 'credit' ? 'true' : 'false' }}"
                                        class="h-11 rounded-[10px] border-[1.5px] font-bold text-[14.5px] flex items-center justify-center gap-2 transition-colors {{ $side === 'credit' ? 'bg-credit text-white border-credit' : 'bg-white border-[#D5DEE3] text-credit hover:border-credit' }}">{!! fa('arrow-up') !!} {{ __('Credit') }}</button>
                                <button type="button" wire:click="$set('side', 'debit')" aria-pressed="{{ $side === 'debit' ? 'true' : 'false' }}"
                                        class="h-11 rounded-[10px] border-[1.5px] font-bold text-[14.5px] flex items-center justify-center gap-2 transition-colors {{ $side === 'debit' ? 'bg-debit text-white border-debit' : 'bg-white border-[#D5DEE3] text-debit hover:border-debit' }}">{!! fa('arrow-down') !!} {{ __('Debit') }}</button>
                            </div>
                        @endif

                        <div class="grid sm:grid-cols-2 gap-4">
                            <div wire:key="acc-{{ $modal }}-{{ $accountId ?? 'none' }}" class="{{ $mode === 'transfer' ? '' : 'sm:col-span-2' }}">
                                <x-account-picker wire:model.live="accountId" :selected="$account" :label="$mode === 'transfer' ? __('From account (debit)') : __('Account')" />
                                @error('accountId')<p class="error" role="alert">{{ $message }}</p>@enderror
                            </div>
                            @if ($mode === 'transfer')
                                <div wire:key="to-{{ $toAccountId ?? 'none' }}">
                                    <x-account-picker wire:model.live="toAccountId" :selected="$to" :label="__('To account (credit)')" />
                                    @error('toAccountId')<p class="error" role="alert">{{ $message }}</p>@enderror
                                </div>
                            @endif
                        </div>

                        {{-- amount and currency, in the colour of the entry --}}
                        <div class="rounded-[12px] border {{ $t['soft'] }} p-3.5 space-y-3">
                            <x-currency-picker :currencies="$currencies" :selected="$currencyId" />
                            <div>
                                <label for="amount" class="field-label {{ $t['text'] }}">{{ __('Amount') }} <span aria-hidden="true">*</span></label>
                                <div class="relative">
                                    <input id="amount" x-data x-amount wire:model.live.debounce.400ms="amount" class="input amount-input num bg-white {{ $t['text'] }} {{ $t['ring'] }}" placeholder="0" autocomplete="off" required>
                                    <span class="absolute inset-y-0 end-4 flex items-center font-extrabold num {{ $t['text'] }}">{{ $cur?->code }}</span>
                                </div>
                                @error('amount')<p class="error" role="alert">{{ $message }}</p>@enderror
                            </div>
                            @if ($account)
                                <div class="grid grid-cols-2 gap-3 pt-2.5 border-t border-black/5 text-[12px]">
                                    <div><div class="text-muted">{{ __('Balance now') }}</div><x-amount :value="$balance" :currency="$cur?->code" class="text-[15px]" /></div>
                                    <div><div class="text-muted">{{ __('After this') }}</div><x-amount :value="$after" :currency="$cur?->code" class="text-[15px]" /></div>
                                </div>
                            @endif
                        </div>

                        @if ($mode === 'entry')
                            <label class="flex items-center gap-3 p-3 rounded-[10px] bg-[#F3F6F7] border border-line cursor-pointer">
                                <span class="relative inline-flex">
                                    <input type="checkbox" wire:model.live="cash" class="peer sr-only">
                                    <span class="w-11 h-6 rounded-full bg-[#C5D2D7] {{ $side === 'credit' ? 'peer-checked:bg-credit' : 'peer-checked:bg-debit' }} transition-colors peer-focus-visible:ring-2 peer-focus-visible:ring-brand/40"></span>
                                    <span class="absolute top-0.5 start-0.5 w-5 h-5 rounded-full bg-white shadow transition-transform peer-checked:translate-x-5 rtl:peer-checked:-translate-x-5"></span>
                                </span>
                                <span class="flex-1">
                                    <span class="block font-bold text-[13.5px]">{{ $side === 'credit' ? __('Into the cash') : __('From the cash') }}</span>
                                    <span class="block text-[12px] text-muted">{{ $cash ? __('The till changes by this amount.') : __('Only the account changes; the till does not.') }}</span>
                                </span>
                            </label>
                        @endif

                        <x-field :label="__('Description')" for="description" error="description">
                            <input id="description" wire:model="description" class="input" placeholder="{{ __('e.g. by hand of …, receipt …') }}">
                        </x-field>
                        <x-field :label="__('Date and time')" for="date" error="date">
                            <x-date-input model="date" id="date" time class="w-full" />
                        </x-field>
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-2 px-5 py-3 border-t border-divider bg-[#F8FAFB]">
                        <button type="button" wire:click="close" class="btn-light">{{ __('Cancel') }}</button>
                        @unless ($editId)
                            <button type="button" wire:click="save(true)" class="btn-ghost" wire:loading.attr="disabled" wire:target="save">{!! fa('plus') !!} {{ __('Save and new') }}</button>
                        @endunless
                        <button type="submit" class="{{ $t['btn'] }} min-w-[120px]" wire:loading.attr="disabled" wire:target="save">{!! fa('check') !!} {{ $editId ? __('Save changes') : __('Save') }}</button>
                    </div>
                </form>
            </div>
        @endteleport
    @endif

    {{-- many credits and debits of one date --}}
    @if ($modal === 'multi')
        @teleport('body')
            <div class="fixed inset-0 z-[70] flex items-end sm:items-center justify-center p-0 sm:p-4" role="dialog" aria-modal="true" aria-labelledby="multi-title" @keydown.escape.window="$wire.close()">
                <div class="absolute inset-0 bg-ink/50"></div>
                <div class="relative w-full sm:max-w-[1080px] max-h-[94dvh] flex flex-col bg-white rounded-t-[18px] sm:rounded-[16px] shadow-[0_20px_50px_rgba(18,28,45,.28)] overflow-hidden">
                    <div class="bg-gradient-to-br from-[#A06910] to-[#D0922A] text-white px-5 py-4 flex items-center gap-3.5">
                        <span class="w-12 h-12 rounded-[13px] bg-white/18 flex items-center justify-center shrink-0 text-[18px]">{!! fa('plus') !!}</span>
                        <div class="flex-1 min-w-0">
                            <h2 id="multi-title" class="font-extrabold text-[18px] leading-tight">{{ __('Multiple entries') }}</h2>
                            <p class="text-[12.5px] text-white/85">{{ __('One date, many credits and debits. They are saved together: all rows or none.') }}</p>
                        </div>
                        <button type="button" wire:click="close" class="w-9 h-9 rounded-[10px] bg-white/15 hover:bg-white/25 flex items-center justify-center" aria-label="{{ __('Close') }}">{!! icon('x', 'w-4 h-4') !!}</button>
                    </div>

                    <div class="px-5 py-3 border-b border-divider bg-[#F8FAFB] flex flex-wrap items-center gap-x-5 gap-y-2">
                        <label class="flex items-center gap-2.5 font-bold text-[13.5px]">{{ __('Date') }}
                            <x-date-input model="multiDate" :clear="false" class="w-auto" />
                        </label>
                        <label class="flex items-center gap-2 text-[13px] font-semibold cursor-pointer">
                            <input type="checkbox" wire:model="multiCash" class="w-4 h-4 accent-[#0E4A5C]"> {{ __('Through the cash (the till changes)') }}
                        </label>
                        @error('multiDate')<p class="error mt-0!" role="alert">{{ $message }}</p>@enderror
                        @error('rows')<p class="error mt-0!" role="alert">{{ $message }}</p>@enderror
                    </div>

                    <div class="overflow-y-auto p-3 sm:p-5 min-h-[260px]">
                        <div class="multi-grid max-lg:hidden px-2 pb-1.5 text-[12px] font-bold text-muted">
                            <span>#</span><span>{{ __('Account') }}</span><span>{{ __('Type') }}</span><span>{{ __('Amount') }}</span><span>{{ __('Currency') }}</span><span>{{ __('Description') }}</span><span></span>
                        </div>
                        <div class="space-y-2">
                            @foreach ($rows as $i => $row)
                                @php $rowErr = collect(['account', 'side', 'amount', 'currency', 'description'])->map(fn ($f) => $errors->first("rows.$i.$f"))->filter(); @endphp
                                <div wire:key="row-{{ $row['key'] }}" class="rounded-[11px] border {{ $rowErr->isNotEmpty() ? 'border-debit/60 bg-debit/5' : 'border-line bg-white' }} p-2">
                                    <div class="multi-grid items-center">
                                        <span class="num text-[12.5px] font-bold text-muted text-center max-lg:hidden">{{ $loop->iteration }}</span>
                                        <div class="max-lg:col-span-3"><x-account-picker wire:model="rows.{{ $i }}.account" :selected="$rowAccounts[$row['account']] ?? null" :placeholder="__('Account: name, number or phone')" /></div>
                                        <select wire:model="rows.{{ $i }}.side" x-data @change="$el.dataset.v = $el.value" data-v="{{ $row['side'] }}" class="select side-select" aria-label="{{ __('Type') }}">
                                            <option value="credit">↑ {{ __('Credit') }}</option>
                                            <option value="debit">↓ {{ __('Debit') }}</option>
                                        </select>
                                        <input x-data x-amount wire:model="rows.{{ $i }}.amount" class="input num font-extrabold text-end" placeholder="0" autocomplete="off" aria-label="{{ __('Amount') }}">
                                        <select wire:model="rows.{{ $i }}.currency" class="select num" aria-label="{{ __('Currency') }}">
                                            @foreach ($currencies as $c)<option value="{{ $c->id }}">{{ $c->code }}</option>@endforeach
                                        </select>
                                        <input wire:model="rows.{{ $i }}.description" class="input max-lg:col-span-3" placeholder="{{ __('Description') }}" aria-label="{{ __('Description') }}"
                                               @if ($loop->last) @keydown.tab="if (!$event.shiftKey) { $wire.addRow() }" @endif>
                                        <div class="flex gap-1 justify-end max-lg:col-span-3">
                                            @if ($loop->last)
                                                <button type="button" wire:click="addRow" class="w-10 h-10 max-lg:flex-1 rounded-[9px] bg-brand text-white hover:bg-[#0B3D4C] flex items-center justify-center gap-2 font-bold text-[13px]" title="{{ __('Add row') }}" aria-label="{{ __('Add row') }}">{!! fa('plus') !!}<span class="lg:hidden">{{ __('Add row') }}</span></button>
                                            @endif
                                            <button type="button" wire:click="removeRow({{ $i }})" class="w-10 h-10 rounded-[9px] border border-line text-muted hover:text-debit hover:border-debit/50 hover:bg-debit-soft flex items-center justify-center" title="{{ __('Remove row') }}" aria-label="{{ __('Remove row') }} {{ $loop->iteration }}">{!! icon('trash', 'w-4 h-4') !!}</button>
                                        </div>
                                    </div>
                                    @if ($rowErr->isNotEmpty())<p class="error px-1" role="alert">{{ $rowErr->implode(' ') }}</p>@endif
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 px-5 py-3 border-t border-divider bg-[#F8FAFB]">
                        <span class="text-[12.5px] text-muted">{{ trans_choice(':count row|:count rows', count($rows), ['count' => count($rows)]) }} · {{ __('Empty rows are skipped.') }}</span>
                        <div class="flex gap-2">
                            <button type="button" wire:click="close" class="btn-light">{{ __('Cancel') }}</button>
                            <button type="button" wire:click="saveMulti" class="btn-brand min-w-[140px]" wire:loading.attr="disabled" wire:target="saveMulti">
                                <span wire:loading.remove wire:target="saveMulti" class="inline-flex items-center gap-2">{!! fa('check') !!} {{ __('Save all') }}</span>
                                <span wire:loading wire:target="saveMulti">{{ __('Saving…') }}</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        @endteleport
    @endif
</div>
