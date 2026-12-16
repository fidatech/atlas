@php $rtl = \App\Http\Middleware\SetLocale::isRtl(); @endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0E4A5C">
    <title>{{ $title ?? '' }} · {{ __('Fida ERP') }} {{ __('Control panel') }}</title>
    <link rel="icon" href="/img/icon.svg" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh">
<div class="lg:flex min-h-dvh">
    <aside class="lg:w-[232px] shrink-0 bg-side border-e border-side-line px-3.5 py-4 lg:sticky lg:top-0 lg:h-dvh flex lg:flex-col gap-1 items-center lg:items-stretch overflow-x-auto">
        <a href="{{ route('admin.tenants') }}" wire:navigate class="flex items-center gap-2.5 px-2 lg:pb-3.5 shrink-0">
            <img src="/img/icon.svg" class="w-9 h-9 rounded-xl" alt="">
            <span class="font-extrabold hidden lg:block">{{ __('Fida ERP') }} <span class="block text-xs text-[#5E6F74] font-semibold">{{ __('Control panel') }}</span></span>
        </a>
        <a href="{{ route('admin.tenants') }}" wire:navigate class="side-link shrink-0" @if (request()->routeIs('admin.tenants', 'admin.clients.*', 'admin.import')) aria-current="page" @endif>{!! icon('building', 'w-[19px] h-[19px]') !!} {{ __('Clients') }}</a>
        <a href="{{ route('admin.plans') }}" wire:navigate class="side-link shrink-0" @if (request()->routeIs('admin.plans')) aria-current="page" @endif>{!! icon('receipt', 'w-[19px] h-[19px]') !!} {{ __('Plans') }}</a>
        <div class="lg:mt-auto flex lg:flex-col gap-2 ms-auto lg:ms-0 shrink-0">
            <div class="hidden lg:flex seg">
                @foreach (\App\Http\Middleware\SetLocale::LOCALES as $code => $label)
                    <a href="{{ url('/language/'.$code) }}" class="seg-item h-8 text-[12px]" aria-current="{{ app()->getLocale() === $code ? 'true' : 'false' }}">{{ $label }}</a>
                @endforeach
            </div>
            <form method="POST" action="{{ route('admin.logout') }}">@csrf<button class="side-link w-full">{!! icon('logout', 'w-[19px] h-[19px]') !!} <span class="hidden lg:inline">{{ __('Sign out') }}</span></button></form>
        </div>
    </aside>
    <div class="flex-1 min-w-0">
        <header class="flex items-center gap-3 px-4 lg:px-7 h-[64px]">
            @isset($back)<a href="{{ $back }}" wire:navigate class="icon-btn w-10 h-10">{!! icon('back', 'w-5 h-5 '.($rtl ? '' : 'rotate-180')) !!}</a>@endisset
            <h1 class="flex-1 font-extrabold text-[19px] truncate">{{ $title ?? '' }}</h1>
            {{ $actions ?? '' }}
        </header>
        <main class="px-4 lg:px-7 pb-12 max-w-[1200px]">
            @if (session('ok'))<div class="mb-4 px-4 py-3 rounded-[14px] bg-credit-soft text-credit-ink font-semibold">{{ session('ok') }}</div>@endif
            {{ $slot }}
        </main>
    </div>
</div>
<div x-data="{ msg: '' }" x-on:toast.window="msg = $event.detail.message; setTimeout(() => msg = '', 3500)" class="fixed z-[60] inset-x-0 bottom-6 flex justify-center pointer-events-none">
    <div x-cloak x-show="msg" x-transition class="px-4 py-3 rounded-[14px] bg-ink text-white text-[14px] font-semibold shadow-lg" x-text="msg"></div>
</div>
</body>
</html>
