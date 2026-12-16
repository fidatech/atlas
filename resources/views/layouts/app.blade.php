@php
    use App\Support\Nav;
    use App\Http\Middleware\SetLocale;
    $rtl = SetLocale::isRtl();
    $company = setting('company_name', tenant('name'));
    $user = auth()->user();
    $pendingIn = \Illuminate\Support\Facades\Cache::remember('tenant:'.tenant('id').':pending_in', 60, fn () => \App\Models\Hawala::where('direction', 'in')->where('status', 'pending')->count());
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0E4A5C">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? __('Atlas') }} · {{ $company }}</title>
    <link rel="manifest" href="{{ route('manifest') }}">
    <link rel="icon" href="/img/icon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/img/icon-192.png">
    <link rel="preload" href="/fonts/vazirmatn-arabic.woff2" as="font" type="font/woff2" crossorigin>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh">
<div class="lg:flex min-h-dvh">
    {{-- Desktop sidebar --}}
    <aside class="hidden lg:flex flex-col gap-0.5 w-[248px] shrink-0 bg-side border-e border-side-line px-3.5 py-[18px] sticky top-0 h-dvh overflow-y-auto print:hidden">
        <a href="{{ route('dashboard') }}" wire:navigate class="flex items-center gap-2.5 px-2 pb-3.5">
            <span class="w-10 h-10 rounded-xl bg-brand text-page flex items-center justify-center font-extrabold text-lg">{{ mb_substr($company, 0, 1) }}</span>
            <span class="min-w-0">
                <span class="block font-extrabold text-[15px] truncate">{{ $company }}</span>
                <span class="block text-xs text-[#5E6F74]">{{ __('Fida ERP · sarafi accounting') }}</span>
            </span>
        </a>
        @foreach (Nav::sections() as $section)
            @php $items = array_filter($section['items'], [Nav::class, 'allowed']); @endphp
            @continue(! $items)
            @if (! $loop->first)
                <div class="px-3 pt-3.5 pb-1.5 text-[11.5px] font-bold text-[#5E6F74]">{{ $section['section'] }}</div>
            @endif
            @foreach ($items as $item)
                <a href="{{ route($item['route']) }}" wire:navigate class="side-link" @if (Nav::active($item)) aria-current="page" @endif>
                    {!! icon($item['icon'], 'w-[19px] h-[19px] shrink-0') !!}
                    <span class="flex-1">{{ $item['label'] }}</span>
                    @if ($item['route'] === 'hawalas.index' && $pendingIn)
                        <span class="min-w-[22px] h-[22px] px-1.5 rounded-full bg-accent text-ink text-xs font-extrabold inline-flex items-center justify-center num">{{ $pendingIn }}</span>
                    @endif
                </a>
            @endforeach
        @endforeach
        <div class="mt-auto pt-4 flex flex-col gap-2.5">
            @can('transactions.create')
                <a href="{{ route('entries.create') }}" wire:navigate class="btn-accent w-full">{!! icon('plus') !!} {{ __('New entry') }}</a>
            @endcan
            <div class="flex items-center gap-2.5 p-2.5 rounded-[14px] bg-white/70 border border-side-line">
                <a href="{{ route('profile') }}" wire:navigate class="w-9 h-9 rounded-full bg-brand-soft text-brand font-extrabold flex items-center justify-center">{{ mb_substr($user->name, 0, 1) }}</a>
                <a href="{{ route('profile') }}" wire:navigate class="flex-1 min-w-0">
                    <span class="block text-[13.5px] font-bold truncate">{{ $user->name }}</span>
                    <span class="block text-xs text-muted truncate">{{ __($user->getRoleNames()->first() ?? '') }}</span>
                </a>
                <form method="POST" action="{{ route('logout') }}">@csrf
                    <button class="w-8 h-8 rounded-lg text-muted hover:bg-white flex items-center justify-center" title="{{ __('Sign out') }}">{!! icon('logout', 'w-[18px] h-[18px]') !!}</button>
                </form>
            </div>
        </div>
    </aside>

    <div class="flex-1 min-w-0 flex flex-col">
        {{-- Top bar --}}
        <header class="sticky top-0 z-30 bg-page/95 backdrop-blur border-b border-line lg:border-b-0 print:hidden">
            <div class="flex items-center gap-2.5 px-4 lg:px-7 h-[60px] lg:h-[68px]">
                @isset($back)
                    <a href="{{ $back }}" wire:navigate class="icon-btn w-10 h-10 lg:hidden">{!! icon('back', 'w-5 h-5 '.($rtl ? '' : 'rotate-180')) !!}</a>
                @else
                    <span class="w-9 h-9 rounded-xl bg-brand text-page flex items-center justify-center font-extrabold lg:hidden">{{ mb_substr($company, 0, 1) }}</span>
                @endisset
                <div class="flex-1 min-w-0">
                    <h1 class="font-extrabold text-[17px] lg:text-[21px] truncate">{{ $title ?? __('Home') }}</h1>
                    @isset($subtitle)<p class="text-[12.5px] text-muted truncate">{{ $subtitle }}</p>@endisset
                </div>
                {{ $actions ?? '' }}
                @can('accounts.view')
                    <a href="{{ route('accounts.index') }}" wire:navigate class="icon-btn w-10 h-10 hidden sm:inline-flex" title="{{ __('Search accounts') }}">{!! icon('search') !!}</a>
                @endcan
                <livewire:tenant.bell />
            </div>
            <div class="hidden items-center gap-2 px-4 py-1.5 text-[12.5px] font-semibold bg-debit-soft text-debit-ink [html[data-offline]_&]:flex">
                {!! icon('offline', 'w-4 h-4') !!} {{ __('No internet. You can look at this page; saving needs a connection.') }}
            </div>
            @if ($subscription && $subscription->isUsable())
                @php $until = $subscription->status === 'trial' ? $subscription->trial_ends_at : $subscription->ends_at; @endphp
                @if ($until && $until->lte(now()->addDays(10)))
                    <div class="flex items-center gap-2 px-4 lg:px-7 py-1.5 text-[12.5px] font-semibold bg-accent-soft text-accent-ink">
                        {!! icon('clock', 'w-4 h-4') !!} {{ __('Your subscription ends on :date', ['date' => $until->format('Y-m-d')]) }}
                    </div>
                @endif
            @endif
        </header>

        <main class="flex-1 px-4 lg:px-7 pt-4 pb-28 lg:pb-10 max-w-[1280px] w-full">
            @if (session('ok'))
                <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 4000)" x-show="show" x-transition
                     class="mb-4 flex items-center gap-2 px-4 py-3 rounded-[14px] bg-credit-soft text-credit-ink font-semibold text-[14px]">
                    {!! icon('check') !!} {{ session('ok') }}
                </div>
            @endif
            {{ $slot }}
        </main>
    </div>
</div>

{{-- Toasts from Livewire actions --}}
<div x-data="{ msg: '' }" x-on:toast.window="msg = $event.detail.message; clearTimeout(window.__t); window.__t = setTimeout(() => msg = '', 3500)"
     class="fixed z-[60] inset-x-0 bottom-[84px] lg:bottom-6 flex justify-center pointer-events-none px-4">
    <div x-cloak x-show="msg" x-transition class="pointer-events-auto px-4 py-3 rounded-[14px] bg-ink text-white text-[14px] font-semibold shadow-lg flex items-center gap-2">
        {!! icon('check', 'w-5 h-5 text-accent') !!}<span x-text="msg"></span>
    </div>
</div>

{{-- Phone tab bar --}}
<nav class="lg:hidden fixed bottom-0 inset-x-0 z-40 bg-white border-t border-line pb-[env(safe-area-inset-bottom)] print:hidden">
    <div class="grid grid-cols-5 items-end h-[64px] px-1">
        <a href="{{ route('dashboard') }}" wire:navigate class="tab-link pb-2" @if (request()->routeIs('dashboard')) aria-current="page" @endif>{!! icon('home', 'w-6 h-6') !!}{{ __('Home') }}</a>
        <a href="{{ route('accounts.index') }}" wire:navigate class="tab-link pb-2" @if (request()->routeIs('accounts.*')) aria-current="page" @endif>{!! icon('users', 'w-6 h-6') !!}{{ __('Accounts') }}</a>
        <div class="flex justify-center">
            @can('transactions.create')
                <a href="{{ route('entries.create') }}" wire:navigate class="-mt-5 w-[58px] h-[58px] rounded-[20px] bg-brand text-white flex items-center justify-center shadow-[0_6px_16px_rgba(14,74,92,.35)] ring-4 ring-page" aria-label="{{ __('New entry') }}">{!! icon('plus', 'w-7 h-7') !!}</a>
            @endcan
        </div>
        <a href="{{ route('hawalas.index') }}" wire:navigate class="tab-link pb-2 relative" @if (request()->routeIs('hawalas.*')) aria-current="page" @endif>
            {!! icon('send', 'w-6 h-6') !!}{{ __('Hawala') }}
            @if ($pendingIn)<span class="absolute top-1 start-1/2 ms-2 min-w-[18px] h-[18px] px-1 rounded-full bg-accent text-ink text-[10.5px] font-extrabold flex items-center justify-center num">{{ $pendingIn }}</span>@endif
        </a>
        <a href="{{ route('more') }}" wire:navigate class="tab-link pb-2" @if (request()->routeIs('more', 'reports.*', 'settings.*', 'journal', 'exchanges.*', 'expenses.*', 'profile', 'notifications')) aria-current="page" @endif>{!! icon('more', 'w-6 h-6') !!}{{ __('More') }}</a>
    </div>
</nav>
</body>
</html>
