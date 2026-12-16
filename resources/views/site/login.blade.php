<x-site-layout :title="__('Sign in').' · '.__('Fida ERP')">
    <section class="bg-gradient-to-b from-[#EAF2F4] to-white min-h-[70vh] flex items-center">
        <div class="w-full max-w-[460px] mx-auto px-4 py-12">
            <form method="POST" action="{{ url('/login') }}" class="rounded-[24px] bg-white border border-line shadow-[0_20px_50px_rgba(20,36,43,.08)] p-6 sm:p-8 space-y-5">
                @csrf
                <div class="text-center">
                    <img src="/img/icon.svg" width="52" height="52" class="mx-auto rounded-[15px]" alt="">
                    <h1 class="mt-4 font-extrabold text-[24px]">{{ __('Sign in to your company') }}</h1>
                    <p class="text-muted text-[14px] mt-1">{{ __('Type the address of your company\'s system.') }}</p>
                </div>
                <div>
                    <div class="flex items-stretch rounded-[14px] border border-line bg-white focus-within:outline-2 focus-within:outline-brand overflow-hidden" dir="ltr">
                        <input name="address" value="{{ old('address') }}" class="flex-1 min-w-0 h-13 px-4 text-[16px] font-bold outline-none num" required autofocus autocomplete="organization" placeholder="kabulstar">
                        <span class="flex items-center px-3 bg-chip text-muted text-[14px] font-semibold num">.{{ $base }}</span>
                    </div>
                    @error('address')<p class="error">{{ $message }}</p>@enderror
                </div>
                <button class="btn-brand w-full h-12 text-[15px]">{{ __('Continue') }}</button>
                <div class="text-center text-[13.5px] text-muted space-y-1">
                    <p>{{ __('Don\'t know the address? Ask your manager.') }}</p>
                    <p>{{ __('New here?') }} <a href="{{ url('/register') }}" class="font-bold text-brand">{{ __('Start free') }}</a></p>
                </div>
            </form>
        </div>
    </section>
</x-site-layout>
