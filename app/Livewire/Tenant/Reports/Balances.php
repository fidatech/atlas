<?php

namespace App\Livewire\Tenant\Reports;

use App\Support\Lookups;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Debtors (بنام, they owe us) and creditors (جمع, we owe them) in one currency. */
class Balances extends Component
{
    #[Url(as: 'c')]
    public ?int $currency = null;

    #[Url]
    public string $side = 'debit';

    #[Url(except: '')]
    public string $grade = '';

    public function render()
    {
        $currencies = Lookups::currencies(false);
        $this->currency = $this->currency ?: $currencies->first()?->id;

        $base = DB::table('account_balances as b')->join('accounts as a', 'a.id', '=', 'b.account_id')
            ->where('a.is_system', false)->whereIn('a.type', ['customer', 'saraf', 'bank'])->where('b.currency_id', $this->currency)
            ->when($this->grade !== '', fn ($w) => $w->where('a.grade_id', $this->grade))
            ->selectRaw('a.id, a.name, a.number, a.phone, a.type, (b.credit_total - b.debit_total) bal');

        $totals = DB::query()->fromSub($base, 'x')
            ->selectRaw('SUM(CASE WHEN bal > 0 THEN bal ELSE 0 END) cr, SUM(CASE WHEN bal < 0 THEN -bal ELSE 0 END) dr, SUM(CASE WHEN bal > 0 THEN 1 ELSE 0 END) ncr, SUM(CASE WHEN bal < 0 THEN 1 ELSE 0 END) ndr')
            ->first();

        $rows = DB::query()->fromSub($base, 'x')
            ->where('bal', $this->side === 'debit' ? '<' : '>', 0)
            ->orderBy('bal', $this->side === 'debit' ? 'asc' : 'desc')
            ->limit(300)->get();

        return view('livewire.tenant.reports.balances', [
            'currencies' => $currencies, 'rows' => $rows, 'totals' => $totals,
            'cur' => $currencies->firstWhere('id', $this->currency), 'grades' => Lookups::grades(),
        ])->title(__('Debtors & creditors'))->layoutData(['back' => route('reports')]);
    }
}
