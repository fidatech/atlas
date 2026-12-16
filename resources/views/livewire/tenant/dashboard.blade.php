<div class="grid lg:grid-cols-[1fr_340px] gap-4 lg:gap-5 items-start">
    <div class="space-y-4 lg:space-y-5 min-w-0">
        {{-- Cash in the till --}}
        <section class="rounded-[22px] bg-brand text-white p-4 lg:p-5 relative overflow-hidden">
            <svg class="absolute -top-10 -end-10 w-48 h-48 opacity-[.12]" viewBox="0 0 100 100" aria-hidden="true"><circle cx="50" cy="50" r="40" fill="none" stroke="#E8A33D" stroke-width="14"/></svg>
            <div class="flex items-center justify-between mb-3 relative">
                <div>
                    <div class="text-[13px] text-white/75 font-semibold">{{ now()->translatedFormat('l') }} · {{ \App\Support\Cal::long(now()) }}</div>
                    <div class="font-extrabold text-[17px]">{{ __('Cash in hand') }}</div>
                </div>
                @if ($cash->count() > 3)
                    <button type="button" wire:click="$toggle('allCash')" class="h-8 px-3 rounded-full bg-white/15 text-[12.5px] font-bold">
                        {{ $allCash ? __('Less') : __('+:n more', ['n' => $cash->count() - 3]) }}
                    </button>
                @endif
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 relative">
                @forelse ($allCash ? $cash : $cash->take(3) as $c)
                    <div class="rounded-2xl bg-white/10 px-3.5 py-3 flex sm:block items-center justify-between">
                        <div class="text-[12.5px] text-white/75 font-semibold">{{ $c['currency']->name() }}</div>
                        <div class="num font-extrabold text-[20px] lg:text-[22px] leading-tight">{{ money($c['amount'], 0) }} <span class="text-[12px] text-accent">{{ $c['currency']->code }}</span></div>
                    </div>
                @empty
                    <div class="text-white/75 text-[14px]">{{ __('The till is empty.') }}</div>
                @endforelse
            </div>
        </section>

        {{-- Quick actions --}}
        <section class="grid grid-cols-3 sm:grid-cols-6 gap-2">
            @php
                $actions = [
                    ['entries.create', ['side' => 'credit'], 'up', 'credit', __('Credit'), 'transactions.create'],
                    ['entries.create', ['side' => 'debit'], 'down', 'debit', __('Debit'), 'transactions.create'],
                    ['exchanges.create', [], 'exchange', 'brand', __('Exchange'), 'exchanges.create'],
                    ['hawalas.create', [], 'send', 'accent', __('Hawala'), 'hawalas.create'],
                    ['expenses.index', ['new' => 1], 'receipt', 'muted', __('Expense'), 'expenses.create'],
                    ['entries.create', ['mode' => 'transfer'], 'transfer', 'brand', __('Transfer'), 'transactions.create'],
                ];
            @endphp
            @foreach ($actions as [$route, $params, $ic, $tone, $label, $perm])
                @can($perm)
                    <a href="{{ route($route, $params) }}" wire:navigate class="card flex flex-col items-center gap-1.5 py-3 hover:border-brand/40">
                        <x-tone-icon :icon="$ic" :tone="$tone" />
                        <span class="text-[13px] font-bold">{{ $label }}</span>
                    </a>
                @endcan
            @endforeach
        </section>

        {{-- Recent --}}
        <section class="card overflow-hidden">
            <div class="flex items-center justify-between px-4 py-3 border-b border-divider">
                <h2 class="font-extrabold">{{ __('Recent transactions') }}</h2>
                <a href="{{ route('journal') }}" wire:navigate class="text-[13px] font-bold text-brand">{{ __('See all') }}</a>
            </div>
            @forelse ($recent as $tx)
                <x-tx-row :tx="$tx" />
            @empty
                <div class="px-4 py-10 text-center text-muted text-[14px]">{{ __('Nothing recorded today yet.') }}</div>
            @endforelse
        </section>
    </div>

    <aside class="space-y-4 lg:space-y-5">
        <section class="grid grid-cols-2 gap-2">
            <div class="card p-3.5">
                <div class="text-[12.5px] text-muted font-semibold">{{ __('Today') }}</div>
                <div class="num font-extrabold text-[22px]">{{ $todayCount }}</div>
                <div class="text-[12px] text-muted">{{ __('transactions') }}</div>
            </div>
            @if ($todayProfit !== null)
                <a href="{{ route('reports.profit') }}" wire:navigate class="card p-3.5">
                    <div class="text-[12.5px] text-muted font-semibold">{{ __('Exchange profit') }}</div>
                    <x-amount :value="$todayProfit" currency="USD" class="text-[20px] font-extrabold block" />
                    <div class="text-[12px] text-muted">{{ __('today') }}</div>
                </a>
            @endif
        </section>
        @can('hawalas.view')
            <section class="card overflow-hidden">
                <div class="px-4 py-3 border-b border-divider font-extrabold">{{ __('Hawalas waiting') }}</div>
                <a href="{{ route('hawalas.index', ['tab' => 'in']) }}" wire:navigate class="row-link">
                    <x-tone-icon icon="down" tone="accent" />
                    <span class="flex-1 font-bold text-[14px]">{{ __('Incoming, to pay') }}</span>
                    <span class="num font-extrabold text-[17px] {{ $pendingIn ? 'text-accent-ink' : 'text-muted' }}">{{ $pendingIn }}</span>
                </a>
                <a href="{{ route('hawalas.index', ['tab' => 'out']) }}" wire:navigate class="row-link">
                    <x-tone-icon icon="up" tone="brand" />
                    <span class="flex-1 font-bold text-[14px]">{{ __('Outgoing, not confirmed') }}</span>
                    <span class="num font-extrabold text-[17px] text-muted">{{ $pendingOut }}</span>
                </a>
            </section>
        @endcan
        <section class="card p-4 hidden lg:block">
            <div class="font-extrabold mb-1">{{ __('Shortcuts') }}</div>
            <div class="text-[13px] text-muted">{{ __('Use the search in Accounts to open any statement by name, number or phone.') }}</div>
        </section>
    </aside>
</div>
