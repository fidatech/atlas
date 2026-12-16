<?php

namespace App\Livewire\Tenant;

use App\Models\Exchange;
use App\Models\Hawala;
use App\Models\Transaction;
use App\Support\Lookups;
use Livewire\Component;

class Dashboard extends Component
{
    public bool $allCash = false;

    public function render()
    {
        $currencies = Lookups::currencies(false)->keyBy('id');
        $cash = collect(Lookups::cash())
            ->filter(fn ($v) => bccomp($v, '0', 4) !== 0)
            ->map(fn ($amount, $id) => ['currency' => $currencies[$id] ?? null, 'amount' => $amount])
            ->filter(fn ($r) => $r['currency'])
            ->sortBy(fn ($r) => [$r['currency']->is_base ? 0 : 1, $r['currency']->sort, $r['currency']->id])
            ->values();

        $today = now()->startOfDay();
        $user = auth()->user();

        return view('livewire.tenant.dashboard', [
            'cash' => $cash,
            'recent' => Transaction::query()->withSummary()->where('status', Transaction::POSTED)
                ->where('posted_at', '>=', $today->copy()->subDays(1))
                ->orderByDesc('posted_at')->orderByDesc('id')->limit(8)->get(),
            'todayCount' => Transaction::query()->where('status', Transaction::POSTED)->where('posted_at', '>=', $today)->count(),
            'todayProfit' => $user->can('reports.profit') ? (string) Exchange::query()->where('status', 'posted')->where('posted_at', '>=', $today)->sum('profit_usd') : null,
            'pendingIn' => Hawala::query()->where('direction', 'in')->where('status', 'pending')->count(),
            'pendingOut' => Hawala::query()->where('direction', 'out')->where('status', 'pending')->count(),
        ])->title(__('Home'));
    }
}
