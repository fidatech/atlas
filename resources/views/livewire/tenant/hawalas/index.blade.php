<div class="space-y-3">
    <x-slot:actions>
        @can('hawalas.create')
            <a href="{{ route('hawalas.create') }}" wire:navigate class="btn-brand h-10">{!! icon('plus') !!} <span class="hidden sm:inline">{{ __('New hawala') }}</span></a>
        @endcan
    </x-slot:actions>
    <div class="flex flex-col sm:flex-row gap-2">
        <div class="seg sm:w-[420px]">
            <button type="button" wire:click="$set('tab', 'in')" class="seg-item" aria-pressed="{{ $tab === 'in' ? 'true' : 'false' }}">{{ __('To pay') }} <span class="ms-1 chip h-5 px-1.5 bg-accent-soft text-accent-ink num">{{ $counts['in'] ?? 0 }}</span></button>
            <button type="button" wire:click="$set('tab', 'out')" class="seg-item" aria-pressed="{{ $tab === 'out' ? 'true' : 'false' }}">{{ __('Sent') }} <span class="ms-1 chip h-5 px-1.5 bg-chip text-muted num">{{ $counts['out'] ?? 0 }}</span></button>
            <button type="button" wire:click="$set('tab', 'all')" class="seg-item" aria-pressed="{{ $tab === 'all' ? 'true' : 'false' }}">{{ __('All') }}</button>
        </div>
        <div class="relative flex-1">
            <input type="search" wire:model.live.debounce.400ms="q" class="input ps-10" placeholder="{{ __('Number, sender or receiver') }}">
            <span class="absolute inset-y-0 start-3 flex items-center text-muted pointer-events-none">{!! icon('search', 'w-[18px] h-[18px]') !!}</span>
        </div>
    </div>

    <div class="card overflow-hidden" wire:loading.class="opacity-60">
        @forelse ($hawalas as $h)
            @php $in = $h->direction === 'in'; @endphp
            <div class="flex items-center gap-3 px-3.5 py-3 border-b border-divider last:border-b-0" wire:key="h-{{ $h->id }}">
                <x-tone-icon :icon="$in ? 'down' : 'up'" :tone="$h->status === 'pending' ? 'accent' : ($h->status === 'cancelled' ? 'muted' : 'credit')" />
                <div class="flex-1 min-w-0">
                    <div class="font-bold text-[14px] truncate">
                        @if ($h->number)<span class="num">#{{ $h->number }}</span> · @endif
                        {{ $in ? ($h->receiver_name ?: '—') : ($h->receiver_name ?: '—') }}
                    </div>
                    <div class="text-[12.5px] text-muted truncate">
                        {{ $in ? __('From') : __('Via') }} {{ $h->partner?->name }}@if ($h->sender_name) · {{ __('Sender') }}: {{ $h->sender_name }}@endif @if ($h->receiver_phone) · <span class="num">{{ $h->receiver_phone }}</span>@endif
                    </div>
                    <div class="text-[11.5px] text-muted num">{{ $h->posted_at->format('Y-m-d H:i') }} ·
                        <span class="{{ $h->status === 'pending' ? 'text-accent-ink font-bold' : '' }}">{{ __('hawala.'.$h->status) }}</span>
                    </div>
                </div>
                <div class="text-end shrink-0 space-y-1">
                    <div class="num font-extrabold text-[15px]">{{ money($h->amount) }} <span class="text-[11.5px]">{{ $h->currency->code }}</span></div>
                    @if ($h->status === 'pending')
                        <div class="flex gap-1 justify-end">
                            @can('hawalas.pay')
                                <button type="button" wire:click="startPay({{ $h->id }})" class="btn-credit btn-sm h-8">{{ $in ? __('Pay') : __('Confirm') }}</button>
                            @endcan
                            @can('hawalas.cancel')
                                <button type="button" wire:click="cancel({{ $h->id }})" wire:confirm="{{ __('Cancel this hawala?') }}" class="btn-ghost btn-sm h-8 w-8 px-0" title="{{ __('Cancel') }}">{!! icon('x', 'w-4 h-4') !!}</button>
                            @endcan
                        </div>
                    @endif
                </div>
            </div>
        @empty
            <div class="px-4 py-12 text-center text-muted">{{ $tab === 'all' ? __('No hawalas.') : __('Nothing waiting. All clear.') }}</div>
        @endforelse
    </div>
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
