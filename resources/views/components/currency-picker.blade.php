@props(['currencies', 'selected' => null, 'model' => 'currencyId', 'label' => null, 'live' => false, 'bind' => null])
{{--
    First four currencies as buttons, the rest in a select: one tap for the usual ones.
    The choice shows at once in the browser; the server learns it with the next request (or straight away with :live).
    Inside an Alpine form, bind="currency" ties it to that form's own value instead.
--}}
<div @if ($bind) x-data="{ get v() { return {{ $bind }} }, set v(x) { {{ $bind }} = x } }" @else x-data="{ v: $wire.entangle('{{ $model }}'){{ $live ? '.live' : '' }} }" @endif>
    <span class="field-label">{{ $label ?? __('Currency') }}</span>
    <div class="flex gap-1.5">
        <div class="seg flex-1">
            @foreach ($currencies->take(4) as $c)
                <button type="button" @click="v = {{ $c->id }}" class="seg-item num" aria-pressed="{{ $selected == $c->id ? 'true' : 'false' }}" :aria-pressed="v == {{ $c->id }} ? 'true' : 'false'">{{ $c->code }}</button>
            @endforeach
        </div>
        @if ($currencies->count() > 4)
            <select x-model.number="v" class="select w-[92px] text-[13px] num" :class="[{{ $currencies->skip(4)->pluck('id')->implode(',') }}].includes(Number(v)) && 'ring-2 ring-brand'" aria-label="{{ $label ?? __('Currency') }}">
                @foreach ($currencies as $c)<option value="{{ $c->id }}">{{ $c->code }}</option>@endforeach
            </select>
        @endif
    </div>
</div>
