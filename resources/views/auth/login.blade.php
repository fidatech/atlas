<x-layouts::guest :title="__('Sign in').' · '.$company">
    <div class="card p-6 shadow-[0_12px_32px_rgba(20,36,43,.10)]">
        <div class="flex items-center gap-3 mb-6">
            <img src="/img/icon.svg" width="48" height="48" alt="" class="rounded-[14px]">
            <div>
                <div class="font-extrabold text-[19px]">{{ $company }}</div>
                <div class="text-[13px] text-muted">{{ __('Sign in to continue') }}</div>
            </div>
        </div>
        <form method="POST" action="{{ $action }}" class="space-y-4" x-data="{ busy: false }" @submit="busy = true">
            @csrf
            <div>
                <label class="field-label" for="email">{{ __('Email') }}</label>
                <input id="email" name="email" type="text" inputmode="email" autocomplete="username" dir="ltr" class="input text-start" value="{{ old('email') }}" required autofocus>
                @error('email')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div x-data="{ show: false }">
                <label class="field-label" for="password">{{ __('Password') }}</label>
                <div class="relative">
                    <input id="password" name="password" :type="show ? 'text' : 'password'" type="password" autocomplete="current-password" dir="ltr" class="input pe-12" required>
                    <button type="button" @click="show = !show" class="absolute inset-y-0 end-0 w-12 flex items-center justify-center text-muted" aria-label="{{ __('Show password') }}">{!! icon('lock', 'w-5 h-5') !!}</button>
                </div>
            </div>
            <button class="btn-brand w-full h-12 text-[15px]" :disabled="busy">
                <span x-show="!busy">{{ __('Sign in') }}</span><span x-cloak x-show="busy">{{ __('Please wait…') }}</span>
            </button>
        </form>
    </div>
    <p class="text-center text-[12px] text-muted mt-4">Atlas · {{ __('sarafi accounting') }}</p>
</x-layouts::guest>
