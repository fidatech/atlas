<div class="max-w-[720px]">
    <x-settings-tabs />
    <form wire:submit="save" class="card p-4 lg:p-5 space-y-4">
        <div><label class="field-label">{{ __('Company name') }}</label><input wire:model="company_name" class="input">@error('company_name')<p class="error">{{ $message }}</p>@enderror</div>
        <div class="grid sm:grid-cols-2 gap-3">
            <div><label class="field-label">{{ __('Phone') }}</label><input wire:model="company_phone" class="input" dir="ltr"></div>
            <div><label class="field-label">{{ __('Default language') }}</label>
                <select wire:model="locale" class="select">
                    @foreach (\App\Http\Middleware\SetLocale::LOCALES as $c => $l)<option value="{{ $c }}">{{ $l }}</option>@endforeach
                </select>
            </div>
        </div>
        <div><label class="field-label">{{ __('Address') }}</label><input wire:model="company_address" class="input"></div>
        <div><label class="field-label">{{ __('Text at the bottom of printed statements') }}</label><textarea wire:model="statement_footer" rows="2" class="input h-auto py-3"></textarea></div>
        <button class="btn-brand">{!! icon('check') !!} {{ __('Save') }}</button>
    </form>
</div>
