<div class="max-w-[900px] space-y-3">
    <x-settings-tabs />
    <select wire:model.live="log" class="select w-auto">
        <option value="">{{ __('Everything') }}</option>
        @foreach ($logs as $l)<option value="{{ $l }}">{{ __('log.'.$l) }}</option>@endforeach
    </select>
    <div class="card overflow-hidden">
        @forelse ($items as $a)
            <div class="flex gap-3 px-4 py-2.5 border-b border-divider last:border-b-0">
                <span class="w-9 h-9 rounded-full bg-chip text-brand font-bold flex items-center justify-center shrink-0">{{ mb_substr($a->causer?->name ?? '·', 0, 1) }}</span>
                <div class="flex-1 min-w-0">
                    <div class="text-[14px]"><span class="font-bold">{{ $a->causer?->name ?? __('System') }}</span> — {{ __('log.'.$a->description) }}@if ($a->subject_type) <span class="text-muted">· {{ class_basename($a->subject_type) }} #{{ $a->subject_id }}</span>@endif</div>
                    <div class="text-[12px] text-muted num">{{ $a->created_at->format('Y-m-d H:i') }} · {{ __('log.'.$a->log_name) }}</div>
                </div>
            </div>
        @empty
            <div class="px-4 py-12 text-center text-muted">—</div>
        @endforelse
    </div>
    <div class="flex justify-end">{{ $items->onEachSide(1)->links('components.pager') }}</div>
</div>
