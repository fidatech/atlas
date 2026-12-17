<?php

namespace App\Livewire\Tenant\Reports;

use App\Support\Lookups;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * The balance sheet: for every currency, the cash in the till, what accounts owe us and what we owe them, the
 * balance of the three, and that balance in US dollars. The last line is one final figure in dollars, which is
 * either positive (the Sarafi has more than it owes) or negative (it owes more than it has).
 */
class BalanceSheet extends Component
{
    /** The day the sheet is drawn for; empty means now. */
    #[Url(except: '')]
    public string $date = '';

    /**
     * @return array{rows:Collection, types:array, cash:string, owed:string, owe:string, net:string, accounts:string, day:?string}
     */
    public static function compute(?string $date = null): array
    {
        $day = null;
        try {
            $day = $date ? Carbon::parse($date)->endOfDay() : null;
        } catch (\Throwable) {
            // a date that cannot be read means now
        }
        // one balance per account and currency: from the running totals for now, from the lines for a past day
        $per = $day
            ? DB::table('transaction_lines as l')->join('accounts as a', 'a.id', '=', 'l.account_id')->where('l.status', 'posted')->where('l.posted_at', '<=', $day)
                ->whereIn('a.type', ['cash', 'customer', 'saraf', 'bank'])
                ->selectRaw('a.id, a.type, l.currency_id, SUM(l.debit) - SUM(l.credit) v')->groupBy('a.id', 'a.type', 'l.currency_id')->get()
            : DB::table('account_balances as b')->join('accounts as a', 'a.id', '=', 'b.account_id')->whereIn('a.type', ['cash', 'customer', 'saraf', 'bank'])
                ->selectRaw('a.id, a.type, b.currency_id, b.debit_total - b.credit_total v')->get();

        $currencies = Lookups::currencies(false)->keyBy('id');
        $zero = ['cash' => '0', 'owed' => '0', 'owe' => '0'];
        $by = [];
        $types = ['cash' => '0', 'customer' => '0', 'saraf' => '0', 'bank' => '0'];
        foreach ($per as $r) {
            $c = $currencies[$r->currency_id] ?? null;
            $v = (string) $r->v;
            if (! $c || bccomp($v, '0', 4) === 0) {
                continue;
            }
            $by[$r->currency_id] ??= $zero;
            if ($r->type === 'cash') {
                $by[$r->currency_id]['cash'] = bcadd($by[$r->currency_id]['cash'], $v, 4);
            } elseif (bccomp($v, '0', 4) > 0) {
                $by[$r->currency_id]['owed'] = bcadd($by[$r->currency_id]['owed'], $v, 4);            // the account owes us
            } else {
                $by[$r->currency_id]['owe'] = bcadd($by[$r->currency_id]['owe'], bcmul($v, '-1', 4), 4);   // we owe the account
            }
            $types[$r->type] = bcadd($types[$r->type], $c->toUsd($v), 4);
        }

        $sum = ['cash' => '0', 'owed' => '0', 'owe' => '0', 'net' => '0'];
        $rows = collect($by)->map(function ($b, $id) use ($currencies, &$sum) {
            $c = $currencies[$id];
            $net = bcsub(bcadd($b['cash'], $b['owed'], 4), $b['owe'], 4);
            $usd = $c->toUsd($net);
            foreach (['cash', 'owed', 'owe'] as $k) {
                $sum[$k] = bcadd($sum[$k], $c->toUsd($b[$k]), 4);
            }
            $sum['net'] = bcadd($sum['net'], $usd, 4);

            return $b + ['currency' => $c, 'net' => $net, 'usd' => $usd];
        })->sortByDesc(fn ($r) => abs((float) $r['usd']))->values();   // the biggest position first

        return ['rows' => $rows, 'types' => $types, 'cash' => $sum['cash'], 'owed' => $sum['owed'], 'owe' => $sum['owe'], 'net' => $sum['net'],
            'accounts' => bcsub($sum['owed'], $sum['owe'], 4), 'day' => $day?->toDateString()];
    }

    public function render()
    {
        return view('livewire.tenant.reports.balance-sheet', self::compute($this->date))
            ->title(__('Balance sheet'))->layoutData(['back' => route('reports')]);
    }
}
