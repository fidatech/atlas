@php
    $side = $debtors ? 'debtors' : 'creditors';
    $tone = $debtors ? 'debit' : 'credit';
    $q = ['c' => $cur?->id, 'grade' => $grade ?: null, 'q' => $this->q ?: null];
@endphp
<div class="space-y-4">
    <x-slot:actions>
        <a href="{{ route($debtors ? 'reports.creditors' : 'reports.debtors', ['c' => $cur?->id]) }}" wire:navigate class="btn-ghost btn-sm h-10">{!! icon($debtors ? 'up' : 'down', 'w-4 h-4') !!} {{ $debtors ? __('Creditors') : __('Debtors') }}</a>
    </x-slot:actions>

    {{-- Summary --}}
    <div class="grid sm:grid-cols-3 gap-3 print:hidden">
        <div class="card p-4 border-s-4 {{ $debtors ? 'border-s-debit' : 'border-s-credit' }}">
            <div class="text-[12.5px] font-semibold text-muted">{{ $debtors ? __('They owe us') : __('We owe them') }} · {{ $cur?->code }}</div>
            <div class="num font-extrabold text-[24px] text-{{ $tone }} mt-0.5">{{ money($totals[$cur?->id]->total ?? 0) }}</div>
        </div>
        <div class="card p-4">
            <div class="text-[12.5px] font-semibold text-muted">{{ __('Accounts') }} · {{ $cur?->code }}</div>
            <div class="num font-extrabold text-[24px] mt-0.5">{{ number_format($totals[$cur?->id]->n ?? 0) }}</div>
        </div>
        <div class="card p-4">
            <div class="text-[12.5px] font-semibold text-muted">{{ __('All currencies, in dollars') }}</div>
            <div class="num font-extrabold text-[24px] mt-0.5">${{ money($usd, 0) }}</div>
        </div>
    </div>

    {{-- Currency tabs --}}
    <nav class="flex gap-1.5 overflow-x-auto pb-1 print:hidden" aria-label="{{ __('Currency') }}">
        @foreach ($currencies as $c)
            <button type="button" wire:click="$set('currency', '{{ $c->id }}')" @if ($c->id === $cur?->id) aria-current="true" @endif
                class="shrink-0 rounded-[12px] border px-3.5 py-2 text-start {{ $c->id === $cur?->id ? 'bg-brand border-brand text-white' : 'bg-white border-line hover:border-brand/40' }}">
                <span class="block text-[12px] font-bold {{ $c->id === $cur?->id ? 'text-white/80' : 'text-muted' }}">{{ $c->code }} · <span class="num">{{ $totals[$c->id]->n ?? 0 }}</span></span>
                <span class="block num font-extrabold text-[14.5px]">{{ money($totals[$c->id]->total ?? 0, 0) }}</span>
            </button>
        @endforeach
    </nav>

    <div class="card">
        <div class="flex flex-wrap items-center gap-2 p-3 border-b border-divider print:hidden">
            <label class="relative flex-1 min-w-[200px]">
                <span class="absolute inset-y-0 start-3 flex items-center text-muted">{!! icon('search', 'w-4 h-4') !!}</span>
                <input type="search" wire:model.live.debounce.300ms="q" class="input ps-9 h-10" placeholder="{{ __('Name, number or phone') }}" aria-label="{{ __('Search') }}">
            </label>
            <select wire:model.live="grade" class="select h-10 w-auto" aria-label="{{ __('Grade') }}">
                <option value="">{{ __('All grades') }}</option>
                @foreach ($grades as $g)<option value="{{ $g->id }}">{{ $g->code }}</option>@endforeach
            </select>
            <x-export-menu :pdf="route('export.balances', ['side' => $side, 'format' => 'pdf'] + $q)" :excel="route('export.balances', ['side' => $side, 'format' => 'xlsx'] + $q)" />
        </div>
        <div class="hidden print:block px-1 pb-3"><div class="font-extrabold text-[18px]">{{ setting('company_name', tenant('name')) }}</div><div>{{ $debtors ? __('Debtors') : __('Creditors') }} · {{ $cur?->code }} · <span class="num">{{ now()->format('Y-m-d') }}</span></div></div>
        <div class="overflow-x-auto" wire:loading.class="opacity-60">
            <table class="t">
                <thead><tr>
                    <th class="w-10">#</th><th>{{ __('Account') }}</th><th class="max-sm:hidden">{{ __('Phone') }}</th><th class="max-md:hidden">{{ __('Grade') }}</th>
                    <th class="max-md:hidden">{{ __('Last change') }}</th><th class="text-end!">{{ __('Amount') }} <span class="num">{{ $cur?->code }}</span></th><th class="print:hidden"></th>
                </tr></thead>
                <tbody>
                @forelse ($rows as $i => $r)
                    @php $wa = $debtors ? \App\Support\WhatsApp::link($r->whatsapp ?: $r->phone, \App\Support\WhatsApp::reminderText($r->name, (string) $r->amount, $cur->code)) : \App\Support\WhatsApp::link($r->whatsapp ?: $r->phone); @endphp
                    <tr class="hover:bg-[#F8FAFB]">
                        <td class="num text-muted">{{ $i + 1 }}</td>
                        <td><a href="{{ route('accounts.show', ['account' => $r->id, 'c' => $cur->id]) }}" wire:navigate class="font-bold hover:text-brand">{{ $r->name }}</a>
                            <span class="block text-[12px] text-muted">{{ __('account.'.$r->type) }} · <span class="num">#{{ $r->number }}</span></span></td>
                        <td class="num max-sm:hidden" dir="ltr">{{ $r->phone }}</td>
                        <td class="max-md:hidden">{{ $r->grade }}</td>
                        <td class="num text-muted max-md:hidden" dir="ltr">{{ substr((string) $r->updated_at, 0, 10) }}</td>
                        <td class="text-end num font-extrabold text-{{ $tone }}">{{ money($r->amount) }}</td>
                        <td class="text-end whitespace-nowrap print:hidden">
                            @if ($wa)<a href="{{ $wa }}" target="_blank" rel="noopener" class="act-btn text-credit hover:bg-credit-soft" title="{{ $debtors ? __('Send a reminder on WhatsApp') : __('WhatsApp') }}" aria-label="{{ __('WhatsApp') }} {{ $r->name }}">{!! icon('whatsapp', 'w-4 h-4') !!}</a>@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-12">{{ $debtors ? __('Nobody owes you in this currency.') : __('You owe nobody in this currency.') }}</td></tr>
                @endforelse
                </tbody>
                @if ($rows->isNotEmpty())
                    <tfoot><tr><td></td><td>{{ __('Total') }} · <span class="num">{{ $rows->count() }}</span></td><td class="max-sm:hidden"></td><td class="max-md:hidden"></td><td class="max-md:hidden"></td>
                        <td class="text-end num text-{{ $tone }}">{{ money($listTotal) }}</td><td class="print:hidden"></td></tr></tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
