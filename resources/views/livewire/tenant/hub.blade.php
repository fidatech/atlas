{{-- Hub page (Reports, Administration): big cards, QuickBooks style. Each card: icon, title, one live figure, what it shows. --}}
<div class="space-y-6">
    <p class="text-[13.5px] text-muted -mt-1">{{ $intro }}</p>
    @foreach ($groups as $group)
        <section>
            @if ($group['group'])
                <h2 class="px-0.5 pb-2.5 text-[12px] font-extrabold tracking-wide text-muted uppercase">{{ $group['group'] }}</h2>
            @endif
            <div class="grid grid-cols-2 gap-2.5 sm:gap-4 xl:grid-cols-3">
                @foreach ($group['items'] as $item)
                    @php $fig = $item['figure'] ? ($figures[$item['figure']] ?? null) : null; @endphp
                    <a href="{{ route($item['route'], $item['params'] ?? []) }}" wire:navigate
                       class="hub-card group">
                        <div class="flex items-start justify-between gap-3">
                            <x-tone-icon :icon="$item['icon']" :tone="$item['tone']" size="w-10 h-10 sm:w-12 sm:h-12" class="rounded-[12px]!" />
                            {!! icon('back', 'hidden sm:block w-5 h-5 text-muted opacity-40 group-hover:opacity-100 group-hover:text-brand rtl:rotate-180') !!}
                        </div>
                        <div class="mt-3 sm:mt-4 font-extrabold text-[14.5px] sm:text-[17px] leading-snug text-ink group-hover:text-brand">{{ $item['label'] }}</div>
                        @if ($fig)
                            <div class="mt-2 flex items-baseline gap-2 flex-wrap">
                                <span class="num font-extrabold text-[19px] sm:text-[24px] leading-none text-ink">{{ $fig[0] }}</span>
                                <span class="text-[11.5px] sm:text-[12.5px] font-semibold text-muted">{{ $fig[1] }}</span>
                            </div>
                        @endif
                        <p class="hidden sm:block mt-2 text-[13px] leading-relaxed text-muted">{{ $item['text'] }}</p>
                        <span class="hidden sm:block mt-auto pt-4 text-[13px] font-bold text-brand">{{ __('Open') }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endforeach
</div>
