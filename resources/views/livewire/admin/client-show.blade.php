<div class="grid lg:grid-cols-2 gap-4 items-start">
    <x-slot:actions>
        <a href="{{ route('admin.import', $tenant) }}" wire:navigate class="btn-ghost h-10">{!! icon('upload', 'w-4 h-4') !!} {{ __('Import old system') }}</a>
        @if ($d = $tenant->domains->first())<a href="{{ request()->getScheme() }}://{{ $d->domain }}{{ in_array(request()->getPort(), [80, 443]) ? '' : ':'.request()->getPort() }}" target="_blank" class="btn-brand h-10">{{ __('Open') }}</a>@endif
    </x-slot:actions>

    <div class="space-y-4">
        <section class="grid grid-cols-3 gap-2">
            @foreach ([['users', __('Users')], ['accounts', __('Accounts')], ['transactions', __('Transactions')]] as [$k, $l])
                <div class="card p-3.5"><div class="text-[12.5px] text-muted font-semibold">{{ $l }}</div><div class="num font-extrabold text-[20px]">{{ $stats ? number_format($stats[$k]) : '—' }}</div></div>
            @endforeach
        </section>
        @if ($stats && $stats['last'])<p class="text-[12.5px] text-muted">{{ __('Last transaction') }}: <span class="num">{{ $stats['last'] }}</span></p>@endif

        <section class="card p-4 space-y-3">
            <div class="font-extrabold">{{ __('Domains') }}</div>
            @foreach ($tenant->domains as $d)
                <div class="flex items-center gap-2">
                    <span class="flex-1 num" dir="ltr">{{ $d->domain }}</span>
                    @if ($tenant->domains->count() > 1)<button type="button" wire:click="removeDomain({{ $d->id }})" wire:confirm="{{ __('Remove this domain?') }}" class="btn-ghost btn-sm">{!! icon('x', 'w-4 h-4') !!}</button>@endif
                </div>
            @endforeach
            <form wire:submit="addDomain" class="flex gap-2"><input x-latin wire:model="newDomain" class="input h-10 num" dir="ltr" placeholder="kochai.atlas.af"><button class="btn-ghost h-10">{{ __('Add') }}</button></form>
            @error('newDomain')<p class="error">{{ $message }}</p>@enderror
        </section>

        <section class="card overflow-hidden">
            <div class="flex items-center justify-between px-4 py-3 border-b border-divider">
                <span class="font-extrabold">{{ __('Imports') }}</span>
                <a href="{{ route('admin.import', $tenant) }}" wire:navigate class="text-[13px] font-bold text-brand">{{ __('New import') }}</a>
            </div>
            @forelse ($imports as $i)
                <a href="{{ route('admin.import', ['tenant' => $tenant, 'import' => $i->id]) }}" wire:navigate class="row-link">
                    <x-tone-icon :icon="$i->status === 'succeeded' ? 'check' : ($i->status === 'failed' ? 'x' : 'clock')" :tone="$i->status === 'succeeded' ? 'credit' : ($i->status === 'failed' ? 'debit' : 'accent')" size="w-9 h-9" />
                    <span class="flex-1 min-w-0"><span class="block font-bold text-[13.5px] truncate num" dir="ltr">{{ $i->file_name }}</span><span class="block text-[12px] text-muted">{{ __('import.'.$i->status) }} · <span class="num">{{ $i->created_at->format('Y-m-d H:i') }}</span></span></span>
                </a>
            @empty
                <div class="px-4 py-6 text-center text-muted text-[13px]">—</div>
            @endforelse
        </section>
    </div>

    <div class="space-y-4">
        <form wire:submit="saveSubscription" class="card p-4 space-y-3">
            <div class="flex items-center justify-between">
                <span class="font-extrabold">{{ __('Subscription') }}</span>
                @if ($sub)<span class="chip {{ $sub->isUsable() ? 'bg-credit-soft text-credit-ink' : 'bg-debit-soft text-debit-ink' }}">{{ $sub->isUsable() ? __('sub.'.$sub->status) : __('Expired') }}</span>@endif
            </div>
            <div class="grid grid-cols-3 gap-2">
                <div><label class="field-label">{{ __('Status') }}</label>
                    <select wire:model="status" class="select">@foreach (['trial', 'active', 'expired', 'cancelled'] as $st)<option value="{{ $st }}">{{ __('sub.'.$st) }}</option>@endforeach</select></div>
                <div><label class="field-label">{{ __('Plan') }}</label>
                    <select wire:model="planId" class="select"><option value="">—</option>@foreach ($plans as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
                <div><label class="field-label">{{ __('Ends') }}</label><input type="date" wire:model="endsAt" class="input num" dir="ltr"></div>
            </div>
            <button class="btn-brand btn-sm">{{ __('Save') }}</button>
        </form>

        <form wire:submit="recordPayment" class="card p-4 space-y-3">
            <div class="font-extrabold">{{ __('Record a payment') }}</div>
            <div class="grid grid-cols-3 gap-2">
                <div><label class="field-label">{{ __('Amount') }}</label><input wire:model="payAmount" class="input num" dir="ltr">@error('payAmount')<p class="error">{{ $message }}</p>@enderror</div>
                <div><label class="field-label">{{ __('Extend by (months)') }}</label><input wire:model="payExtend" type="number" class="input num" dir="ltr"></div>
                <div><label class="field-label">{{ __('Method') }}</label><input wire:model="payMethod" class="input" placeholder="{{ __('cash, bank, hawala…') }}"></div>
            </div>
            <input wire:model="payNote" class="input" placeholder="{{ __('Note') }}">
            <button class="btn-credit btn-sm">{{ __('Record and extend') }}</button>
            @if ($payments->isNotEmpty())
                <div class="border-t border-divider pt-2">
                    @foreach ($payments as $p)
                        <div class="flex justify-between text-[13px] py-1"><span class="num">{{ $p->paid_at->format('Y-m-d') }}</span><span>{{ $p->method }}</span><span class="num font-bold">{{ money($p->amount) }} {{ $p->currency }}</span></div>
                    @endforeach
                </div>
            @endif
        </form>
    </div>
</div>
