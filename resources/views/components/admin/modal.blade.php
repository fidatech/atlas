@props(['show', 'title', 'wide' => false])
{{-- A dialog bound to a Livewire boolean: <x-admin.modal show="showForm" :title="..."> --}}
<div x-data="{ open: $wire.entangle('{{ $show }}') }" x-show="open" x-cloak class="fixed inset-0 z-[70] flex items-end sm:items-center justify-center p-0 sm:p-4" @keydown.escape.window="open = false">
    <div class="absolute inset-0 bg-ink/45" @click="open = false"></div>
    <div x-show="open" x-transition class="relative w-full {{ $wide ? 'sm:max-w-[760px]' : 'sm:max-w-[520px]' }} max-h-[92dvh] overflow-y-auto bg-white rounded-t-[18px] sm:rounded-[16px] shadow-[0_14px_38px_rgba(18,28,45,.2)]">
        <div class="sticky top-0 bg-white flex items-center justify-between gap-3 px-5 py-3.5 border-b border-divider">
            <div class="font-extrabold text-[16px]">{{ $title }}</div>
            <button type="button" class="icon-btn w-9 h-9" @click="open = false">{!! icon('x', 'w-4 h-4') !!}</button>
        </div>
        <div class="p-5">{{ $slot }}</div>
    </div>
</div>
