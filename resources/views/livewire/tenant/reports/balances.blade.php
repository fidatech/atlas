<div class="space-y-3">
    <div class="flex flex-wrap gap-2 items-center">
        <select wire:model.live="currency" class="select w-auto num">
            @foreach ($currencies as $c)<option value="{{ $c->id }}">{{ $c->code }} · {{ $c->name() }}</option>@endforeach
        </select>
        <select wire:model.live="grade" class="select w-auto">
            <option value="">{{ __('All grades') }}</option>
            @foreach ($grades as $g)<option value="{{ $g->id }}">{{ $g->code }}</option>@endforeach
        </select>
        <button type="button" data-print class="btn-ghost">{!! icon('print', 'w-4 h-4') !!} {{ __('Print') }}</button>
    </div>
    <div class="grid grid-cols-2 gap-2">
        <button type="button" wire:click="$set('side', 'debit')" class="card p-4 text-start {{ $side === 'debit' ? 'ring-2 ring-debit border-debit' : '' }}">
            <div class="text-[12.5px] text-muted font-semibold">↓ {{ __('Debtors — they owe us') }} · <span class="num">{{ (int) $totals->ndr }}</span></div>
            <div class="num font-extrabold text-[20px] text-debit">{{ money($totals->dr) }} <span class="text-[12px]">{{ $cur?->code }}</span></div>
        </button>
        <button type="button" wire:click="$set('side', 'credit')" class="card p-4 text-start {{ $side === 'credit' ? 'ring-2 ring-credit border-credit' : '' }}">
            <div class="text-[12.5px] text-muted font-semibold">↑ {{ __('Creditors — we owe them') }} · <span class="num">{{ (int) $totals->ncr }}</span></div>
            <div class="num font-extrabold text-[20px] text-credit">{{ money($totals->cr) }} <span class="text-[12px]">{{ $cur?->code }}</span></div>
        </button>
    </div>
    <div class="card overflow-hidden" wire:loading.class="opacity-60">
        @forelse ($rows as $r)
            <a href="{{ route('accounts.show', ['account' => $r->id, 'c' => $currency]) }}" wire:navigate class="row-link">
                <span class="w-10 h-10 rounded-full bg-chip text-brand font-extrabold flex items-center justify-center text-[12.5px] num shrink-0">{{ $r->number }}</span>
                <span class="flex-1 min-w-0">
                    <span class="block font-bold text-[14px] truncate">{{ $r->name }}</span>
                    <span class="block text-[12px] text-muted">{{ __('account.'.$r->type) }}@if ($r->phone) · <span class="num">{{ $r->phone }}</span>@endif</span>
                </span>
                <x-amount :value="$r->bal" :currency="$cur?->code" />
            </a>
        @empty
            <div class="px-4 py-12 text-center text-muted">—</div>
        @endforelse
    </div>
</div>
