<div class="space-y-3">
    <x-slot:actions>
        <a href="{{ route('admin.clients.create') }}" wire:navigate class="btn-brand h-10">{!! icon('plus') !!} {{ __('New client') }}</a>
    </x-slot:actions>
    <input type="search" wire:model.live.debounce.300ms="q" class="input max-w-[420px]" placeholder="{{ __('Search clients') }}">
    <div class="card overflow-x-auto">
        <table class="t min-w-[720px]">
            <thead><tr><th>{{ __('Client') }}</th><th>{{ __('Domain') }}</th><th>{{ __('Plan') }}</th><th>{{ __('Subscription') }}</th><th>{{ __('Ends') }}</th></tr></thead>
            <tbody>
            @foreach ($tenants as $t)
                @php $s = $t->subscriptions->first(); $until = $s ? ($s->status === 'trial' ? $s->trial_ends_at : $s->ends_at) : null; @endphp
                <tr class="hover:bg-[#F8FAFB] cursor-pointer" onclick="Livewire.navigate('{{ route('admin.clients.show', $t) }}')">
                    <td><div class="font-bold">{{ $t->name }}</div><div class="text-[12px] text-muted num">{{ $t->id }}</div></td>
                    <td class="num text-[13px]" dir="ltr">{{ $t->domains->pluck('domain')->join(', ') ?: '—' }}</td>
                    <td>{{ $s?->plan?->name ?? '—' }}</td>
                    <td>
                        @if (! $s)<span class="chip bg-chip text-muted">{{ __('None') }}</span>
                        @elseif ($s->isUsable())<span class="chip bg-credit-soft text-credit-ink">{{ __('sub.'.$s->status) }}</span>
                        @else<span class="chip bg-debit-soft text-debit-ink">{{ __('Expired') }}</span>@endif
                    </td>
                    <td class="num text-[13px] {{ $until && $until->lte(now()->addDays(10)) ? 'text-debit font-bold' : '' }}">{{ $until?->format('Y-m-d') ?? '—' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
