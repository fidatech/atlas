<?php

namespace App\Livewire\Tenant;

use App\Models\Account;
use App\Models\Exchange;
use App\Models\Hawala;
use App\Models\Transaction;
use App\Support\Lookups;
use App\Support\Nav;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

/** Reports page: big cards (QuickBooks style), each with one live figure, opening the report behind it. */
class ReportsHub extends Component
{
    public function render()
    {
        $groups = collect(Nav::reports())
            ->map(fn ($g) => $g + ['items' => array_values(array_filter($g['items'], [Nav::class, 'allowed']))])
            ->filter(fn ($g) => $g['items'])->values();
        $wanted = $groups->flatMap(fn ($g) => array_column($g['items'], 'figure'))->filter()->all();

        return view('livewire.tenant.hub', [
            'groups' => $groups,
            'figures' => $this->figures($wanted),
            'intro' => __('Pick a report. The figure on each card is for today or this month.'),
        ])->title(__('Reports'));
    }

    /** @param  list<string>  $wanted  @return array<string, array{0:string,1:string}> value, caption */
    private function figures(array $wanted): array
    {
        $f = [];
        $today = now()->startOfDay();
        $month = now()->startOfMonth();

        if (in_array('cash', $wanted)) {
            $currencies = Lookups::currencies(false)->keyBy('id');
            $usd = '0';
            foreach (Lookups::cash() as $id => $amount) {
                if (isset($currencies[$id])) {
                    $usd = bcadd($usd, $currencies[$id]->toUsd($amount), 4);
                }
            }
            $f['cash'] = ['$'.money($usd, 0), __('cash, in dollars')];
        }
        if (in_array('debtors', $wanted)) {
            $n = DB::table('account_balances as b')->join('accounts as a', 'a.id', '=', 'b.account_id')
                ->where('a.is_system', false)->whereIn('a.type', ['customer', 'saraf', 'bank'])
                ->whereColumn('b.debit_total', '>', 'b.credit_total')->distinct()->count('a.id');
            $f['debtors'] = [number_format($n), __('accounts owe you')];
        }
        if (in_array('accounts', $wanted)) {
            $f['accounts'] = [number_format(Account::query()->where('is_system', false)->where('is_active', true)->count()), __('active accounts')];
        }
        if (in_array('profit', $wanted)) {
            $f['profit'] = ['$'.money((string) Exchange::query()->where('status', 'posted')->where('posted_at', '>=', $month)->sum('profit_usd'), 0), __('exchange profit this month')];
        }
        if (in_array('exchanges', $wanted)) {
            $f['exchanges'] = [number_format(Exchange::query()->where('status', 'posted')->where('posted_at', '>=', $today)->count()), __('exchanges today')];
        }
        if (in_array('hawalas', $wanted)) {
            $f['hawalas'] = [number_format(Hawala::query()->where('status', 'pending')->count()), __('waiting to be paid')];
        }
        if (in_array('expenses', $wanted)) {
            $f['expenses'] = [number_format(Transaction::query()->where('status', Transaction::POSTED)->where('type', 'expense')->where('posted_at', '>=', $month)->count()), __('expenses this month')];
        }
        if (in_array('today', $wanted)) {
            $f['today'] = [number_format(Transaction::query()->where('status', Transaction::POSTED)->where('posted_at', '>=', $today)->count()), __('transactions today')];
        }

        return $f;
    }
}
