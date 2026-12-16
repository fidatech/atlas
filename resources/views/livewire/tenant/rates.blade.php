<div>
    <button type="button" wire:click="show" class="h-10 px-2.5 rounded-[10px] bg-accent/15 text-accent-ink hover:bg-accent/25 flex items-center gap-1.5 text-[12.5px] font-bold" title="{{ __('Today\'s rates') }}" aria-haspopup="dialog">
        {!! icon('trend', 'w-[17px] h-[17px]') !!}<span class="max-sm:hidden">{{ __('Rates') }}</span>
        <span wire:loading wire:target="show" class="w-3 h-3 rounded-full border-2 border-current border-t-transparent animate-spin"></span>
    </button>

    @if ($open)
        @teleport('body')
            <div class="fixed inset-0 z-[70] flex items-end sm:items-center justify-center p-0 sm:p-4" role="dialog" aria-modal="true" aria-labelledby="rates-title"
                 x-data="{ amount: '', from: 'USD', to: '{{ $rows->first()['currency']->code ?? 'USD' }}', r: { USD: 1, @foreach ($rows as $row)'{{ $row['currency']->code }}': {{ (float) $row['currency']->rate_to_usd }}, @endforeach },
                     get result() { const a = parseFloat(String(this.amount).replace(/,/g, '')); if (!a || !this.r[this.from] || !this.r[this.to]) return ''; return (a / this.r[this.from] * this.r[this.to]).toLocaleString('en-US', { maximumFractionDigits: 2 }); } }"
                 x-init="$nextTick(() => $refs.first?.focus())" @keydown.escape.window="$wire.set('open', false)">
                <div class="absolute inset-0 bg-ink/45" wire:click="$set('open', false)"></div>
                <form wire:submit="save" class="relative w-full sm:max-w-[620px] max-h-[92dvh] flex flex-col bg-white rounded-t-[18px] sm:rounded-[16px] shadow-[0_14px_38px_rgba(18,28,45,.2)]">
                    <div class="flex items-center gap-3 px-5 py-3.5 border-b border-divider">
                        <x-tone-icon icon="trend" tone="accent" size="w-10 h-10" />
                        <div class="flex-1 min-w-0">
                            <h2 id="rates-title" class="font-extrabold text-[16px]">{{ __('Today\'s rates') }}</h2>
                            <p class="text-[12.5px] text-muted">{{ now()->translatedFormat('l') }} · {{ \App\Support\Cal::long(now()) }} · {{ __('units for 1 :code', ['code' => $base?->code ?? 'USD']) }}</p>
                        </div>
                        <button type="button" class="icon-btn w-9 h-9" wire:click="$set('open', false)" aria-label="{{ __('Close') }}">{!! icon('x', 'w-4 h-4') !!}</button>
                    </div>

                    <div class="overflow-y-auto">
                        @forelse ($rows as $row)
                            @php $c = $row['currency']; @endphp
                            <div class="flex items-center gap-3 px-5 py-2.5 border-b border-divider" wire:key="rate-{{ $c->id }}">
                                <span class="w-11 h-11 rounded-[12px] bg-brand-soft text-brand font-extrabold text-[12.5px] num flex items-center justify-center shrink-0">{{ $c->code }}</span>
                                <label for="rate-{{ $c->id }}" class="flex-1 min-w-0">
                                    <span class="block font-bold text-[14px] truncate">{{ $c->name() }}</span>
                                    <span class="flex items-center gap-1.5 text-[11.5px] text-muted">
                                        @if ($row['today'])
                                            <span class="chip bg-credit/10 text-credit h-5 text-[11px]">{{ __('Updated today') }}</span>
                                        @elseif ($row['last'])
                                            <span class="num" dir="ltr">{{ $row['last']->effective_at->cal() }}</span>
                                        @endif
                                        @if ($row['prev'])
                                            <span class="num {{ $row['move'] > 0 ? 'text-debit' : 'text-credit' }}" dir="ltr">{{ $row['move'] > 0 ? '▲' : '▼' }} {{ \App\Livewire\Tenant\Rates::plain($row['prev']) }}</span>
                                        @endif
                                    </span>
                                </label>
                                <div class="w-[132px] shrink-0">
                                    @if ($canEdit)
                                        <input id="rate-{{ $c->id }}" @if ($loop->first) x-ref="first" @endif type="text" inputmode="decimal" dir="ltr" wire:model="rates.{{ $c->id }}"
                                               class="input num font-extrabold text-[16px] text-end @error('rates.'.$c->id) border-debit! @enderror" autocomplete="off" @focus="$el.select()">
                                    @else
                                        <div class="num font-extrabold text-[17px] text-end" dir="ltr">{{ \App\Livewire\Tenant\Rates::plain((string) $c->rate_to_usd) }}</div>
                                    @endif
                                </div>
                            </div>
                            @error('rates.'.$c->id)<p class="px-5 py-1 text-[12px] text-debit bg-debit/5">{{ $c->code }}: {{ $message }}</p>@enderror
                        @empty
                            <p class="px-5 py-10 text-center text-muted text-[13.5px]">{{ __('No other currency is in use.') }}</p>
                        @endforelse

                        @if ($rows->isNotEmpty())
                            {{-- quick converter, worked out in the browser --}}
                            <div class="px-5 py-3.5 bg-[#F8FAFB]">
                                <div class="text-[12px] font-extrabold text-muted mb-2">{{ __('Quick conversion') }}</div>
                                <div class="flex flex-wrap items-center gap-2" dir="ltr">
                                    <input type="text" inputmode="decimal" x-model="amount" class="input num w-[120px] flex-1" placeholder="1,000" aria-label="{{ __('Amount') }}">
                                    <select x-model="from" class="select w-[100px] num" aria-label="{{ __('From') }}"><template x-for="(v, k) in r" :key="k"><option :value="k" x-text="k" :selected="k === from"></option></template></select>
                                    <span class="text-muted">→</span>
                                    <select x-model="to" class="select w-[100px] num" aria-label="{{ __('To') }}"><template x-for="(v, k) in r" :key="k"><option :value="k" x-text="k" :selected="k === to"></option></template></select>
                                    <span class="num font-extrabold text-[17px] text-brand min-w-[110px] text-end" x-text="result || '—'"></span>
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="flex items-center justify-between gap-2 px-5 py-3 border-t border-divider">
                        @can('rates.manage')
                            <a href="{{ route('settings.currencies') }}" wire:navigate class="text-[13px] font-bold text-brand">{{ __('Currencies & rates') }}</a>
                        @else
                            <span></span>
                        @endcan
                        <div class="flex gap-2">
                            <button type="button" class="btn-ghost" wire:click="$set('open', false)">{{ $canEdit ? __('Cancel') : __('Close') }}</button>
                            @if ($canEdit && $rows->isNotEmpty())
                                <button type="submit" class="btn-brand" wire:loading.attr="disabled" wire:target="save">{!! icon('check', 'w-4 h-4') !!} {{ __('Save rates') }}</button>
                            @endif
                        </div>
                    </div>
                </form>
            </div>
        @endteleport
    @endif
</div>
