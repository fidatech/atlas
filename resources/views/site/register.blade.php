<x-site-layout :title="__('Start free').' · '.__('Fida ERP')">
    <section class="bg-gradient-to-b from-[#EAF2F4] to-white">
        <div class="max-w-[1100px] mx-auto px-4 lg:px-6 py-10 lg:py-16 grid lg:grid-cols-[1fr_400px] gap-8 lg:gap-12 items-start">
            <form method="POST" action="{{ url('/register') }}" class="rounded-[24px] bg-white border border-line shadow-[0_20px_50px_rgba(20,36,43,.08)] p-5 sm:p-8 space-y-5"
                  x-data="{
                      address: @js(old('address', '')), state: '', message: '', busy: false, show: false, t: null,
                      check() {
                          clearTimeout(this.t); this.address = this.address.toLowerCase().replace(/[^a-z0-9]/g, '');
                          if (this.address.length < 3) { this.state = ''; return; }
                          this.state = 'checking';
                          this.t = setTimeout(async () => {
                              const r = await fetch('{{ url('/register/check') }}?name=' + encodeURIComponent(this.address)).then(r => r.json()).catch(() => null);
                              if (!r) { this.state = ''; return; }
                              this.state = r.ok ? 'ok' : 'taken'; this.message = r.message || '';
                          }, 350);
                      },
                      suggest(e) { if (!this.address || this.state === '') { this.address = e.target.value.toLowerCase().replace(/[^a-z0-9]/g, '').slice(0, 20); this.check(); } }
                  }" @submit="busy = true">
                @csrf
                <div>
                    <h1 class="font-extrabold text-[26px] lg:text-[30px]">{{ __('Open your sarafi\'s system') }}</h1>
                    <p class="text-muted mt-1">{{ __(':n days free. No card needed.', ['n' => $trialDays]) }}</p>
                </div>
                <input type="text" name="website" class="hidden" tabindex="-1" autocomplete="off" aria-hidden="true">

                <fieldset class="space-y-4">
                    <legend class="text-[12.5px] font-bold text-muted mb-2">{{ __('Your company') }}</legend>
                    <div>
                        <label class="field-label" for="company">{{ __('Company name') }}</label>
                        <input id="company" name="company" value="{{ old('company') }}" class="input" required autofocus placeholder="{{ __('e.g. Kabul Star Sarafi') }}">
                        @error('company')<p class="error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="field-label" for="address">{{ __('Address of your system') }}</label>
                        <div class="flex items-stretch rounded-[14px] border bg-white focus-within:outline-2 focus-within:outline-brand overflow-hidden"
                             :class="state === 'taken' ? 'border-debit' : (state === 'ok' ? 'border-credit' : 'border-line')" dir="ltr">
                            <input id="address" name="address" x-model="address" @input="check()" class="flex-1 min-w-0 h-12 px-3.5 text-[15px] font-bold outline-none num" required autocomplete="off" placeholder="kabulstar" maxlength="30">
                            <span class="flex items-center px-3 bg-chip text-muted text-[14px] font-semibold num">.{{ $base }}</span>
                        </div>
                        <p class="text-[12.5px] mt-1.5 min-h-[18px]">
                            <span x-cloak x-show="state === 'checking'" class="text-muted">{{ __('Checking…') }}</span>
                            <span x-cloak x-show="state === 'ok'" class="text-credit font-semibold">✓ <span class="num" dir="ltr" x-text="address + '.{{ $base }}'"></span> {{ __('is free') }}</span>
                            <span x-cloak x-show="state === 'taken'" class="text-debit font-semibold" x-text="message"></span>
                            <span x-show="state === ''" class="text-muted">{{ __('English letters and digits. Your staff will open this address.') }}</span>
                        </p>
                        @error('address')<p class="error">{{ $message }}</p>@enderror
                    </div>
                </fieldset>

                <fieldset class="space-y-4">
                    <legend class="text-[12.5px] font-bold text-muted mb-2">{{ __('You, the owner') }}</legend>
                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="field-label" for="name">{{ __('Your name') }}</label>
                            <input id="name" name="name" value="{{ old('name') }}" class="input" required autocomplete="name">
                            @error('name')<p class="error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="field-label" for="phone">{{ __('Phone / WhatsApp') }}</label>
                            <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" class="input num" dir="ltr" required autocomplete="tel" placeholder="+93…">
                            @error('phone')<p class="error">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <div>
                        <label class="field-label" for="email">{{ __('Email (you sign in with it)') }}</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" class="input" dir="ltr" required autocomplete="email">
                        @error('email')<p class="error">{{ $message }}</p>@enderror
                    </div>
                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="field-label" for="password">{{ __('Password') }}</label>
                            <div class="relative">
                                <input id="password" name="password" :type="show ? 'text' : 'password'" type="password" class="input pe-12" dir="ltr" required minlength="8" autocomplete="new-password">
                                <button type="button" @click="show = !show" class="absolute inset-y-0 end-0 w-12 flex items-center justify-center text-muted" aria-label="{{ __('Show password') }}">{!! icon('lock', 'w-5 h-5') !!}</button>
                            </div>
                            @error('password')<p class="error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="field-label" for="password_confirmation">{{ __('Repeat password') }}</label>
                            <input id="password_confirmation" name="password_confirmation" :type="show ? 'text' : 'password'" type="password" class="input" dir="ltr" required autocomplete="new-password">
                        </div>
                    </div>
                    <div>
                        <span class="field-label">{{ __('Language of the system') }}</span>
                        <div class="seg">
                            @foreach (\App\Http\Middleware\SetLocale::LOCALES as $code => $label)
                                <label class="seg-item cursor-pointer has-[:checked]:bg-white has-[:checked]:text-ink has-[:checked]:font-bold has-[:checked]:shadow-[0_1px_2px_rgba(20,36,43,.08)]">
                                    <input type="radio" name="locale" value="{{ $code }}" class="sr-only" @checked(old('locale', app()->getLocale()) === $code)> {{ $label }}
                                </label>
                            @endforeach
                        </div>
                    </div>
                </fieldset>

                <label class="flex items-start gap-2.5 text-[13.5px]">
                    <input type="checkbox" name="terms" value="1" class="w-4 h-4 mt-0.5 accent-brand" required @checked(old('terms'))>
                    <span>{{ __('I agree that my company\'s data is kept on Fida ERP\'s servers and that Fida Technologies may contact me about my account.') }}</span>
                </label>
                @error('terms')<p class="error -mt-3">{{ $message }}</p>@enderror

                <button class="btn-brand w-full h-13 text-[16px]" :disabled="busy || state === 'taken'">
                    <span x-show="!busy">{{ __('Create my system') }}</span>
                    <span x-cloak x-show="busy" class="flex items-center gap-2">
                        <svg class="w-5 h-5 animate-spin" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3" opacity=".3"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                        {{ __('Creating your system… about half a minute') }}
                    </span>
                </button>
                <p class="text-center text-[13.5px] text-muted">{{ __('Already have a system?') }} <a href="{{ url('/login') }}" class="font-bold text-brand">{{ __('Sign in') }}</a></p>
            </form>

            <aside class="space-y-4 lg:sticky lg:top-24">
                <div class="rounded-[22px] bg-brand text-white p-6">
                    <div class="font-extrabold text-[18px]">{{ __('What you get') }}</div>
                    <ul class="mt-4 space-y-3 text-[14.5px]">
                        @foreach ([__('Your own address and your own database'), __('Credit, debit, exchange, hawala, expenses'), __('Statements, cash and profit reports'), __('Users with their own permissions'), __('Dari, Pashto and English')] as $li)
                            <li class="flex gap-2.5">{!! icon('check', 'w-5 h-5 text-accent shrink-0') !!} {{ $li }}</li>
                        @endforeach
                    </ul>
                </div>
                <a href="https://wa.me/{{ config('atlas.support_whatsapp') }}" class="flex items-center gap-3 rounded-[18px] border border-line bg-white p-4">
                    <x-tone-icon icon="whatsapp" tone="credit" />
                    <span><span class="block font-bold">{{ __('Need help?') }}</span><span class="block text-[13px] text-muted">{{ __('We set it up with you on WhatsApp.') }}</span></span>
                </a>
            </aside>
        </div>
    </section>
</x-site-layout>
