{{-- Reports and Administration: a directory. Key figures on top, then groups of rows: icon, name, what it is, one live figure. --}}
<div class="space-y-5" x-data="{ q: '' }">
    @if ($stats)
        <div class="grid grid-cols-2 xl:grid-cols-4 gap-3">
            @foreach ($stats as $st)
                <a href="{{ $st['href'] }}" wire:navigate class="card p-4 flex items-center gap-3 hover:border-brand/40 transition-colors">
                    <x-tone-icon :icon="$st['icon']" :tone="$st['tone']" size="w-10 h-10" />
                    <span class="min-w-0"><span class="block text-[12px] font-semibold text-muted truncate">{{ $st['label'] }}</span><span class="block num font-extrabold text-[19px] leading-tight">{{ $st['value'] }}</span></span>
                </a>
            @endforeach
        </div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-[13.5px] text-muted">{{ $intro }}</p>
        <label class="relative w-full sm:w-[280px]">
            <span class="absolute inset-y-0 start-3 flex items-center text-muted">{!! icon('search', 'w-4 h-4') !!}</span>
            <input type="search" x-model="q" class="input ps-9 h-10" placeholder="{{ __('Find a page') }}" aria-label="{{ __('Find a page') }}">
        </label>
    </div>

    @foreach ($groups as $group)
        <section class="card overflow-hidden" x-data="{ n: {{ count($group['items']) }} }" x-show="!q.trim() || [...$el.querySelectorAll('[data-hit]')].some((e) => e.dataset.find.includes(q.trim().toLowerCase()))" aria-labelledby="hub-{{ $loop->index }}">
            <header class="flex items-center gap-2 px-4 lg:px-5 py-3 border-b border-divider bg-[#F8FAFB]">
                <h2 id="hub-{{ $loop->index }}" class="font-extrabold text-[14px]">{{ $group['group'] }}</h2>
                <span class="num text-[11.5px] font-bold text-muted bg-white border border-line rounded-full px-2 py-0.5">{{ count($group['items']) }}</span>
            </header>
            <div class="grid md:grid-cols-2 hub-grid">
                @foreach ($group['items'] as $item)
                    @php $fig = $item['figure'] ? ($figures[$item['figure']] ?? null) : null; @endphp
                    <a href="{{ route($item['route'], $item['params'] ?? []) }}" wire:navigate data-hit data-find="{{ mb_strtolower($item['label'].' '.$item['text']) }}" class="hub-row group"
                       x-bind:hidden="!!q.trim() && !$el.dataset.find.includes(q.trim().toLowerCase())">
                        <x-tone-icon :icon="$item['icon']" :tone="$item['tone']" size="w-11 h-11" class="rounded-[12px]!" />
                        <span class="flex-1 min-w-0">
                            <span class="block font-bold text-[14.5px] group-hover:text-brand">{{ $item['label'] }}</span>
                            <span class="block text-[12.5px] text-muted leading-snug line-clamp-2">{{ $item['text'] }}</span>
                        </span>
                        @if ($fig)
                            <span class="text-end shrink-0 max-w-[40%]">
                                <span class="block num font-extrabold text-[15.5px]">{{ $fig[0] }}</span>
                                <span class="block text-[11.5px] text-muted leading-tight">{{ $fig[1] }}</span>
                            </span>
                        @endif
                        {!! icon('back', 'w-4 h-4 text-muted/60 group-hover:text-brand shrink-0 rtl:rotate-180') !!}
                    </a>
                @endforeach
            </div>
        </section>
    @endforeach
</div>
