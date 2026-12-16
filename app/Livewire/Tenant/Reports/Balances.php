<?php

namespace App\Livewire\Tenant\Reports;

use App\Models\Currency;
use App\Support\Lookups;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Debtors (they owe us) or creditors (we owe them): one page each, per currency.
 * The route decides the side: /reports/debtors or /reports/creditors.
 */
class Balances extends Component
{
    public string $side = 'debit';

    #[Url(as: 'c', except: '')]
    public string $currency = '';

    #[Url(except: '')]
    public string $grade = '';

    #[Url(except: '')]
    public string $q = '';

    public function mount(string $side = 'debit'): void
    {
        $this->side = $side === 'credit' ? 'credit' : 'debit';
    }

    /** Accounts of one side in one currency, biggest first. */
    public static function rows(string $side, int $currencyId, string $grade = '', string $q = '', int $limit = 500)
    {
        return DB::table('account_balances as b')->join('accounts as a', 'a.id', '=', 'b.account_id')
            ->leftJoin('account_grades as g', 'g.id', '=', 'a.grade_id')
            ->where('a.is_system', false)->whereIn('a.type', ['customer', 'saraf', 'bank'])->where('b.currency_id', $currencyId)
            ->when($grade !== '', fn ($w) => $w->where('a.grade_id', $grade))
            ->when($q !== '', fn ($w) => $w->where(fn ($w) => $w->where('a.name', 'like', "%{$q}%")->orWhere('a.phone', 'like', "%{$q}%")->orWhere('a.number', $q)))
            ->whereRaw($side === 'debit' ? 'b.debit_total > b.credit_total' : 'b.credit_total > b.debit_total')
            ->selectRaw('a.id, a.name, a.number, a.phone, a.whatsapp, a.type, g.code grade, ABS(b.credit_total - b.debit_total) amount, b.updated_at')
            ->orderByDesc('amount')->limit($limit)->get();
    }

    /** Count and total of one side for every currency. @return array<int, object{n:int,total:string}> */
    public static function totals(string $side): array
    {
        return DB::table('account_balances as b')->join('accounts as a', 'a.id', '=', 'b.account_id')
            ->where('a.is_system', false)->whereIn('a.type', ['customer', 'saraf', 'bank'])
            ->whereRaw($side === 'debit' ? 'b.debit_total > b.credit_total' : 'b.credit_total > b.debit_total')
            ->selectRaw('b.currency_id, COUNT(*) n, SUM(ABS(b.credit_total - b.debit_total)) total')->groupBy('b.currency_id')
            ->get()->keyBy('currency_id')->all();
    }

    public function render()
    {
        $currencies = Lookups::currencies(false);
        $totals = self::totals($this->side);
        if ($this->currency === '' || ! $currencies->firstWhere('id', (int) $this->currency)) {
            // open on the currency with the most accounts on this side
            $this->currency = (string) (collect($totals)->sortByDesc('n')->keys()->first() ?? $currencies->first()?->id);
        }
        $cur = $currencies->firstWhere('id', (int) $this->currency);
        $rows = $cur ? self::rows($this->side, $cur->id, $this->grade, trim($this->q)) : collect();
        $usd = '0';
        foreach ($totals as $cid => $t) {
            if ($c = $currencies->firstWhere('id', $cid)) {
                $usd = bcadd($usd, $c->toUsd((string) $t->total), 4);
            }
        }
        $debtors = $this->side === 'debit';

        return view('livewire.tenant.reports.balances', [
            'currencies' => $currencies->filter(fn (Currency $c) => isset($totals[$c->id]) || $c->id === $cur?->id)->values(),
            'rows' => $rows, 'totals' => $totals, 'cur' => $cur, 'usd' => $usd, 'grades' => Lookups::grades(), 'debtors' => $debtors,
            'listTotal' => $rows->reduce(fn ($c, $r) => bcadd($c, (string) $r->amount, 4), '0'),
        ])->title($debtors ? __('Debtors') : __('Creditors'))
            ->layoutData(['back' => route('reports'), 'subtitle' => $debtors ? __('They owe us') : __('We owe them')]);
    }
}
