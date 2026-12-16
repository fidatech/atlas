<?php

namespace App\Services\Ledger;

use App\Models\Account;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;

/**
 * Account statement per currency, with running balance.
 *
 * Order: posted_at, then transaction id, then line id — the same order the old system used
 * (entries.created_at, entries.id), because imported transactions keep the old order of ids.
 * Balance is credit − debit for customer-side accounts and debit − credit for cash and expenses.
 */
class Statement
{
    /**
     * @return array{opening:string, closing:string, lines:list<object>}
     */
    public function for(Account $account, int $currencyId, ?string $from = null, ?string $to = null): array
    {
        $sign = $account->isDebitNormal() ? -1 : 1;

        $base = DB::table('transaction_lines as l')
            ->join('transactions as t', 't.id', '=', 'l.transaction_id')
            ->where('l.account_id', $account->id)
            ->where('l.currency_id', $currencyId)
            ->where('l.status', Transaction::POSTED);

        $opening = '0.0000';
        if ($from) {
            $o = (clone $base)->where('l.posted_at', '<', $from)->selectRaw('COALESCE(SUM(l.credit),0) c, COALESCE(SUM(l.debit),0) d')->first();
            $opening = self::signed(bcsub((string) $o->c, (string) $o->d, 4), $sign);
        }

        $rows = (clone $base)
            ->when($from, fn ($q) => $q->where('l.posted_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('l.posted_at', '<=', $to))
            ->orderBy('l.posted_at')->orderBy('l.transaction_id')->orderBy('l.id')
            ->select('l.id', 'l.transaction_id', 't.number', 't.type', 'l.posted_at', 'l.debit', 'l.credit',
                DB::raw('COALESCE(l.description, t.description) as description'), 't.legacy_entry_id')
            ->get();

        $running = $opening;
        foreach ($rows as $row) {
            $running = bcadd($running, self::signed(bcsub((string) $row->credit, (string) $row->debit, 4), $sign), 4);
            $row->balance = $running;
        }

        return ['opening' => $opening, 'closing' => $running, 'lines' => $rows->all()];
    }

    private static function signed(string $value, int $sign): string
    {
        return $sign > 0 ? $value : bcmul($value, '-1', 4);
    }
}
