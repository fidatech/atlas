<div class="space-y-3">
    <x-slot:actions>
        @can('accounts.create')
            <a href="{{ route('accounts.create') }}" wire:navigate class="btn-brand h-10 hidden sm:inline-flex">{!! icon('plus') !!} {{ __('New account') }}</a>
            <a href="{{ route('accounts.create') }}" wire:navigate class="icon-btn w-10 h-10 sm:hidden bg-brand! text-white! border-brand!" aria-label="{{ __('New account') }}">{!! icon('plus') !!}</a>
        @endcan
    </x-slot:actions>

    <div class="flex flex-col sm:flex-row gap-2">
        <div class="relative flex-1">
            <input type="search" wire:model.live.debounce.350ms="q" class="input ps-10" placeholder="{{ __('Search by name, number or phone') }}" autofocus>
            <span class="absolute inset-y-0 start-3 flex items-center text-muted pointer-events-none">{!! icon('search', 'w-[18px] h-[18px]') !!}</span>
        </div>
        <div class="flex gap-2">
            <select wire:model.live="type" class="select h-12 flex-1 sm:w-40">
                <option value="">{{ __('All types') }}</option>
                @foreach ($types as $t)<option value="{{ $t }}">{{ __('account.'.$t) }}</option>@endforeach
            </select>
            <select wire:model.live="grade" class="select h-12 flex-1 sm:w-36">
                <option value="">{{ __('All grades') }}</option>
                @foreach ($grades as $g)<option value="{{ $g->id }}">{{ $g->code }} · {{ $g->{'name_'.app()->getLocale()} ?: $g->name_en }}</option>@endforeach
            </select>
        </div>
    </div>

    <div class="card overflow-hidden" wire:loading.class="opacity-60">
        @forelse ($accounts as $a)
            @php $bal = $balances[$a->id] ?? collect(); @endphp
            <a href="{{ route('accounts.show', $a) }}" wire:navigate class="row-link">
                <span class="w-11 h-11 rounded-full {{ $a->is_system ? 'bg-brand text-white' : 'bg-chip text-brand' }} font-extrabold flex items-center justify-center text-[13px] num shrink-0">{{ $a->number }}</span>
                <span class="flex-1 min-w-0">
                    <span class="flex items-center gap-1.5">
                        <span class="font-bold text-[14.5px] truncate">{{ $a->name }}</span>
                        @if ($a->grade)<span class="chip bg-accent-soft text-accent-ink h-5 px-1.5 text-[11px]">{{ $a->grade->code }}</span>@endif
                    </span>
                    <span class="block text-[12.5px] text-muted truncate">{{ __('account.'.$a->type) }}@if ($a->phone) · <span class="num">{{ $a->phone }}</span>@endif</span>
                </span>
                <span class="flex flex-col items-end gap-0.5 shrink-0 max-w-[48%]">
                    @foreach ($bal->take(3) as $b)
                        @php $v = bcsub((string) $b->credit_total, (string) $b->debit_total, 4); if ($a->isDebitNormal()) $v = bcmul($v, '-1', 4); @endphp
                        @if (bccomp($v, '0', 4) !== 0)
                            <x-amount :value="$v" :currency="$currencies[$b->currency_id]->code ?? ''" class="text-[13.5px]" :decimals="0" />
                        @endif
                    @endforeach
                    @if ($bal->count() > 3)<span class="text-[11.5px] text-muted">+{{ $bal->count() - 3 }}</span>@endif
                </span>
            </a>
        @empty
            <div class="px-4 py-12 text-center">
                <x-tone-icon icon="users" tone="muted" class="mx-auto mb-3" size="w-12 h-12" />
                <div class="font-bold">{{ __('No account found.') }}</div>
                @if ($q)<div class="text-muted text-[13px] mt-1">{{ __('Try another name, number or phone.') }}</div>@endif
            </div>
        @endforelse
    </div>

    <div class="flex items-center justify-between gap-3">
        <label class="flex items-center gap-2 text-[13px] text-muted"><input type="checkbox" wire:model.live="inactive" class="w-4 h-4 accent-brand"> {{ __('Show closed accounts') }}</label>
        {{ $accounts->onEachSide(1)->links('components.pager') }}
    </div>
</div>
