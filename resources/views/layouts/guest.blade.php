@php $rtl = \App\Http\Middleware\SetLocale::isRtl(); @endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0E4A5C">
    <title>{{ $title ?? 'Atlas' }}</title>
    @if (tenancy()->initialized)<link rel="manifest" href="{{ route('manifest') }}">@endif
    <link rel="icon" href="/img/icon.svg" type="image/svg+xml">
    <link rel="preload" href="/fonts/vazirmatn-arabic.woff2" as="font" type="font/woff2" crossorigin>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh flex flex-col">
    <div class="h-[190px] bg-brand relative overflow-hidden">
        <svg class="absolute inset-0 w-full h-full opacity-[.10]" aria-hidden="true"><defs><pattern id="g" width="28" height="28" patternUnits="userSpaceOnUse"><path d="M0 14h28M14 0v28" stroke="#E8A33D" stroke-width="1"/></pattern></defs><rect width="100%" height="100%" fill="url(#g)"/></svg>
    </div>
    <main class="flex-1 -mt-[120px] px-4 pb-10 relative">
        <div class="mx-auto w-full max-w-[420px]">
            {{ $slot }}
        </div>
        <div class="mt-6 flex justify-center gap-1 text-[13px]">
            @foreach (\App\Http\Middleware\SetLocale::LOCALES as $code => $label)
                <a href="{{ url('/language/'.$code) }}" class="px-3 py-1.5 rounded-lg {{ app()->getLocale() === $code ? 'bg-white border border-line font-bold' : 'text-muted' }}">{{ $label }}</a>
            @endforeach
        </div>
    </main>
</body>
</html>
