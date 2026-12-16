<form wire:submit="save" class="max-w-[720px] space-y-4">
    <div class="card p-4 lg:p-5 space-y-4">
        <div>
            <span class="field-label">{{ __('Type') }}</span>
            <div class="seg">
                @foreach (['customer', 'saraf', 'bank', 'expense'] as $t)
                    <button type="button" wire:click="$set('type', '{{ $t }}')" class="seg-item" aria-pressed="{{ $type === $t ? 'true' : 'false' }}">{{ __('account.'.$t) }}</button>
                @endforeach
            </div>
        </div>
        <div class="grid sm:grid-cols-[1fr_140px] gap-3">
            <div>
                <label class="field-label" for="name">{{ __('Name') }}</label>
                <input id="name" wire:model="name" class="input" autofocus required>
                @error('name')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="field-label" for="number">{{ __('Account number') }}</label>
                <input id="number" wire:model="number" inputmode="numeric" dir="ltr" class="input text-center num font-bold">
                @error('number')<p class="error">{{ $message }}</p>@enderror
            </div>
        </div>
        <div class="grid sm:grid-cols-2 gap-3">
            <div>
                <label class="field-label" for="whatsapp">{{ __('WhatsApp number') }}</label>
                <div dir="ltr" class="flex items-stretch rounded-[14px] border border-line bg-white overflow-hidden focus-within:outline-2 focus-within:outline-brand">
                    <span class="flex items-center ps-3.5 text-credit">{!! icon('whatsapp', 'w-[18px] h-[18px]') !!}</span>
                    <input id="whatsapp" wire:model="whatsapp" type="tel" inputmode="tel" x-latin class="flex-1 min-w-0 h-12 px-3.5 bg-transparent text-[15px] outline-none text-left" placeholder="+93 7XX XXX XXX">
                </div>
                @error('whatsapp')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="field-label" for="address">{{ __('Address') }}</label>
                <input id="address" wire:model="address" class="input">
            </div>
        </div>
        <div>
            <label class="field-label" for="notes">{{ __('Notes') }}</label>
            <textarea id="notes" wire:model="notes" rows="2" class="input h-auto py-3"></textarea>
        </div>
        @if ($account)
            <label class="flex items-center gap-2 text-[14px]"><input type="checkbox" wire:model="is_active" class="w-4 h-4 accent-brand"> {{ __('Account is open') }}</label>
        @endif
    </div>
    <div class="flex gap-2">
        <button class="btn-brand flex-1 sm:flex-none sm:min-w-40 h-12" wire:loading.attr="disabled">{!! icon('check') !!} {{ __('Save') }}</button>
        <a href="{{ $account ? route('accounts.show', $account) : route('accounts.index') }}" wire:navigate class="btn-ghost h-12">{{ __('Cancel') }}</a>
    </div>
</form>
