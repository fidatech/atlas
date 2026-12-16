@props(['currencies', 'selected' => null, 'model' => 'currencyId', 'label' => null])
{{-- First four currencies as buttons, the rest in a select: one tap for the usual ones. --}}
<div>
    <span class="field-label">{{ $label ?? __('Currency') }}</span>
    <div class="flex gap-1.5">
        <div class="seg flex-1">
            @foreach ($currencies->take(4) as $c)
                <button type="button" wire:click="$set('{{ $model }}', {{ $c->id }})" class="seg-item num" aria-pressed="{{ $selected == $c->id ? 'true' : 'false' }}">{{ $c->code }}</button>
            @endforeach
        </div>
        @if ($currencies->count() > 4)
            <select wire:model.live="{{ $model }}" class="select w-[92px] h-12 text-[13px] num {{ $currencies->skip(4)->pluck('id')->contains($selected) ? 'ring-2 ring-brand' : '' }}">
                <option value="" disabled>…</option>
                @foreach ($currencies as $c)<option value="{{ $c->id }}">{{ $c->code }}</option>@endforeach
            </select>
        @endif
    </div>
</div>
