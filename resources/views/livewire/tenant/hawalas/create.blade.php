<form wire:submit="save" class="grid lg:grid-cols-2 gap-4 items-start max-w-[1100px]">
    <div class="space-y-3.5">
        <div class="seg">
            <button type="button" wire:click="$set('direction', 'out')" class="seg-item" aria-pressed="{{ $direction === 'out' ? 'true' : 'false' }}">↑ {{ __('Send (outgoing)') }}</button>
            <button type="button" wire:click="$set('direction', 'in')" class="seg-item" aria-pressed="{{ $direction === 'in' ? 'true' : 'false' }}">↓ {{ __('Receive (incoming)') }}</button>
        </div>
        <div class="card p-4 space-y-4">
            <div wire:key="p-{{ $partnerId ?? 'none' }}">
                <x-account-picker wire:model.live="partnerId" :selected="$partner" types="saraf,bank,customer" :label="$direction === 'out' ? __('Partner saraf who pays it') : __('Partner saraf who sent it')" />
                @error('partnerId')<p class="error">{{ $message }}</p>@enderror
            </div>
            <x-currency-picker :currencies="$currencies" :selected="$currencyId" />
            <div class="grid grid-cols-[1fr_130px] gap-2">
                <div>
                    <label class="field-label">{{ __('Amount') }}</label>
                    <input x-data x-amount wire:model.live.debounce.450ms="amount" class="input h-14 text-[22px] font-extrabold num text-center" placeholder="0">
                    @error('amount')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="field-label">{{ __('Commission') }}</label>
                    <input x-data x-amount wire:model.live.debounce.450ms="commission" class="input h-14 text-[17px] font-bold num text-center" placeholder="0">
                </div>
            </div>
            @if ($direction === 'out')
                <div>
                    <span class="field-label">{{ __('Paid by the customer') }}</span>
                    <div class="seg">
                        <button type="button" wire:click="$set('funding', 'cash')" class="seg-item" aria-pressed="{{ $funding === 'cash' ? 'true' : 'false' }}">{{ __('In cash') }}</button>
                        <button type="button" wire:click="$set('funding', 'account')" class="seg-item" aria-pressed="{{ $funding === 'account' ? 'true' : 'false' }}">{{ __('From account') }}</button>
                    </div>
                </div>
                @if ($funding === 'account')
                    <div wire:key="c-{{ $customerId ?? 'none' }}">
                        <x-account-picker wire:model.live="customerId" :selected="$customer" :label="__('Customer account')" />
                        @error('customerId')<p class="error">{{ $message }}</p>@enderror
                    </div>
                @endif
                <div class="rounded-[14px] bg-chip px-4 py-3 flex justify-between text-[14px]">
                    <span class="text-muted font-semibold">{{ __('Customer pays in total') }}</span>
                    <span class="num font-extrabold">{{ money($total) }} {{ $cur?->code }}</span>
                </div>
            @else
                <p class="text-[12.5px] text-muted">{{ __('It waits in "To pay" until you pay the receiver. Nothing changes in the balances before that.') }}</p>
            @endif
        </div>
    </div>

    <div class="space-y-3.5">
        <div class="card p-4 space-y-3">
            <div class="grid grid-cols-2 gap-2">
                <div><label class="field-label">{{ __('Hawala number') }}</label><input wire:model="number" class="input num" dir="ltr"></div>
                <div><label class="field-label">{{ __('Destination') }}</label><input wire:model="destination" class="input"></div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div><label class="field-label">{{ __('Sender') }}</label><input wire:model="sender_name" class="input"></div>
                <div><label class="field-label">{{ __('Sender phone') }}</label><input wire:model="sender_phone" type="tel" class="input" dir="ltr"></div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div><label class="field-label">{{ __('Receiver') }}</label><input wire:model="receiver_name" class="input">@error('receiver_name')<p class="error">{{ $message }}</p>@enderror</div>
                <div><label class="field-label">{{ __('Receiver phone') }}</label><input wire:model="receiver_phone" type="tel" class="input" dir="ltr"></div>
            </div>
            <div><label class="field-label">{{ __('Notes') }}</label><input wire:model="notes" class="input"></div>
        </div>
        <button class="btn-brand w-full h-14 text-[16px]" wire:loading.attr="disabled" wire:target="save">{!! icon('check') !!} {{ __('Save hawala') }}</button>
    </div>
</form>
