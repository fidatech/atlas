<div class="space-y-4 max-w-[640px]">
    <a href="{{ route('profile') }}" wire:navigate class="card flex items-center gap-3 p-4">
        <span class="w-12 h-12 rounded-full bg-brand-soft text-brand font-extrabold text-lg flex items-center justify-center">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
        <span class="flex-1 min-w-0">
            <span class="block font-extrabold">{{ auth()->user()->name }}</span>
            <span class="block text-[13px] text-muted">{{ __(auth()->user()->getRoleNames()->first() ?? '') }} · {{ __('Profile and password') }}</span>
        </span>
        {!! icon('back', 'w-5 h-5 text-muted rtl:rotate-180') !!}
    </a>
    @foreach ($sections as $section)
        @php $items = array_filter($section['items'], [\App\Support\Nav::class, 'allowed']); @endphp
        @continue(! $items)
        <section>
            <div class="px-1 pb-1.5 text-[12.5px] font-bold text-muted">{{ $section['section'] }}</div>
            <div class="card overflow-hidden">
                @foreach ($items as $item)
                    <a href="{{ route($item['route']) }}" wire:navigate class="row-link">
                        <x-tone-icon :icon="$item['icon']" tone="brand" size="w-9 h-9" />
                        <span class="flex-1 font-bold text-[14.5px]">{{ $item['label'] }}</span>
                        {!! icon('back', 'w-4 h-4 text-muted rtl:rotate-180') !!}
                    </a>
                @endforeach
            </div>
        </section>
    @endforeach
    <section>
        <div class="px-1 pb-1.5 text-[12.5px] font-bold text-muted">{{ __('Language') }}</div>
        <div class="seg">
            @foreach (\App\Http\Middleware\SetLocale::LOCALES as $code => $label)
                <a href="{{ route('language', $code) }}" class="seg-item" aria-current="{{ app()->getLocale() === $code ? 'true' : 'false' }}">{{ $label }}</a>
            @endforeach
        </div>
    </section>
    <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn-ghost w-full text-debit">{!! icon('logout') !!} {{ __('Sign out') }}</button></form>
</div>
