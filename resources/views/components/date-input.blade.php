@props(['model', 'live' => false, 'time' => false, 'id' => null, 'clear' => true])
{{-- A date (or date and time) in the user's calendar. The Livewire value is always Gregorian: "2026-12-16" or "2026-12-16T14:30". --}}
@php
    $cal = \App\Support\Cal::current();
    [$cy] = \App\Support\Cal::convert((int) date('Y'), (int) date('n'), (int) date('j'));
@endphp
@if ($cal === 'gregorian')
    <input @if ($id) id="{{ $id }}" @endif type="{{ $time ? 'datetime-local' : 'date' }}" wire:model{{ $live ? '.live' : '' }}="{{ $model }}" dir="ltr" {{ $attributes->merge(['class' => 'input num date-native']) }}>
@else
    <div x-data="calDate('{{ $cal }}', $wire.entangle('{{ $model }}'){{ $live ? '.live' : '' }}, {{ $time ? 'true' : 'false' }})" dir="ltr"
         {{ $attributes->merge(['class' => 'inline-flex items-stretch gap-1 max-w-full']) }} role="group" aria-label="{{ __('Date') }}">
        <select x-model="d" @change="write()" class="select w-[70px]! px-2! num" aria-label="{{ __('Day') }}" @if ($id) id="{{ $id }}" @endif>
            <option value="">{{ __('Day') }}</option>
            <template x-for="n in days" :key="n"><option :value="n" x-text="n" :selected="String(n) === d"></option></template>
        </select>
        <select x-model="m" @change="write()" class="select flex-1 min-w-[96px] px-2!" dir="{{ \App\Http\Middleware\SetLocale::isRtl() ? 'rtl' : 'ltr' }}" aria-label="{{ __('Month') }}">
            <option value="">{{ __('Month') }}</option>
            @foreach (\App\Support\Cal::months() as $i => $name)<option value="{{ $i + 1 }}">{{ $i + 1 }} · {{ $name }}</option>@endforeach
        </select>
        <select x-model="y" @change="write()" class="select w-[88px]! px-2! num" aria-label="{{ __('Year') }}">
            <option value="">{{ __('Year') }}</option>
            @for ($yy = $cy + 1; $yy >= $cy - 12; $yy--)<option value="{{ $yy }}">{{ $yy }}</option>@endfor
        </select>
        @if ($time)<input type="time" x-model="t" @change="write()" class="input w-[104px]! px-2! num" aria-label="{{ __('Time') }}">@endif
        @if ($clear && ! $time)<button type="button" x-show="y || m || d" x-cloak @click="clear()" class="btn-light w-[34px] px-0! shrink-0" aria-label="{{ __('Clear') }}">{!! icon('x', 'w-3.5 h-3.5') !!}</button>@endif
    </div>
@endif
