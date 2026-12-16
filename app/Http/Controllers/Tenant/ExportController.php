<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Middleware\SetLocale;
use App\Livewire\Tenant\Journal;
use App\Livewire\Tenant\Reports\Balances;
use App\Livewire\Tenant\Reports\Cash;
use App\Livewire\Tenant\Reports\Movement;
use App\Livewire\Tenant\Reports\Profit;
use App\Livewire\Tenant\Reports\UsdBalances;
use App\Models\Account;
use App\Models\Currency;
use App\Models\Exchange;
use App\Models\Hawala;
use App\Models\Setting;
use App\Models\Transaction;
use App\Services\Ledger\Statement;
use App\Support\Export\Pdf;
use App\Support\Export\Sheet;
use App\Support\Lookups;
use App\Support\WhatsApp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * PDF (mPDF) and Excel files of the statement, the journal, debtors, creditors, cash and profit;
 * the printable slip of one transaction; and the WhatsApp message about it.
 */
class ExportController extends Controller
{
    /** Company block for the head of every paper. */
    private function company(): array
    {
        $logo = extension_loaded('gd') && Setting::get('logo_version') && Storage::disk('local')->exists('branding/logo.png') ? Storage::disk('local')->path('branding/logo.png') : null;

        return [
            'company' => setting('company_name', tenant('name')),
            'logo' => $logo,
            'phones' => Setting::list('company_phones') ?: array_filter([setting('company_phone')]),
            'email' => setting('company_email'),
            'address' => setting('company_address'),
        ];
    }

    /** One table → PDF or Excel. $cols: [label, align, width%]; numbers in $rows are decimal strings. */
    private function table(string $format, string $title, array $meta, array $cols, array $rows, ?array $foot, array $numeric, bool $landscape = false, array $tones = [], int $boldLast = 0): Response
    {
        $name = $title.' '.now()->cal();
        abort_if($format === 'xlsx' && ! class_exists(\ZipArchive::class), 503, 'zip');
        abort_if($format === 'pdf' && ! extension_loaded('mbstring'), 503, 'pdf');
        if ($format === 'xlsx') {
            $conv = fn (array $r) => array_map(fn ($v, $i) => in_array($i, $numeric, true) ? Sheet::num($v, true) : (string) ($v ?? ''), $r, array_keys($r));

            return Sheet::download($name, array_merge([$this->company()['company'].' — '.$title], $meta), array_column($cols, 0),
                array_map($conv, $rows), $foot ? $conv($foot) : null, array_map(fn ($c) => (int) round(($c[2] ?? 12) * 1.1), $cols), $tones, $boldLast);
        }
        // a signed column (a balance) prints without the minus: its colour and the word say which side it is
        $fmt = fn (array $r) => array_map(fn ($v, $i) => in_array($i, $numeric, true) ? ((float) $v == 0.0 ? '' : money(($tones[$i] ?? '') === 'signed' ? ltrim((string) $v, '-') : $v)) : $v, $r, array_keys($r));
        $tone = fn (array $r) => array_map(fn ($v, $i) => match ($tones[$i] ?? '') {
            'credit' => 'credit', 'debit' => 'debit',
            'signed' => is_numeric($v) && (float) $v != 0.0 ? ((float) $v > 0 ? 'credit' : 'debit') : '',
            'word' => is_numeric($r[$i - 1] ?? null) && (float) $r[$i - 1] != 0.0 ? ((float) $r[$i - 1] > 0 ? 'credit' : 'debit') : '',   // "Credit"/"Debit" beside a signed figure
            default => '',
        }, $r, array_keys($r));

        // "Label: value" lines: keep each left-to-right value (dates, phones, codes) in one piece
        $meta = array_map(function (string $line) {
            [$label, $value] = array_pad(explode(': ', $line, 2), 2, null);

            return $value === null ? $line : $label.': '.implode(' · ', array_map([Pdf::class, 'ltr'], explode(' · ', $value)));
        }, $meta);

        return Pdf::view('exports.table', $this->company() + [
            'title' => $title, 'meta' => $meta, 'cols' => $cols, 'rows' => array_map($fmt, $rows), 'foot' => $foot ? $fmt($foot) : null,
            'rowTones' => array_map($tone, $rows), 'footTones' => $foot ? $tone($foot) : [], 'tones' => $tones, 'boldLast' => $boldLast,
        ], $name, 'A4', $landscape ? 'L' : 'P');
    }

    private function format(string $format): string
    {
        abort_unless(in_array($format, ['pdf', 'xlsx'], true), 404);
        @set_time_limit(120);

        return $format;
    }

    public function statement(Request $request, Account $account, string $format, Statement $statement): Response
    {
        $format = $this->format($format);
        $currency = Currency::query()->findOrFail((int) $request->query('c'));
        $from = $request->query('from') ?: null;
        $to = $request->query('to') ? $request->query('to').' 23:59:59' : null;
        $data = $statement->for($account, $currency->id, $from, $to);
        $cr = '0';
        $dr = '0';
        $rows = [['', '', '', __('Opening balance'), '', '', $data['opening']]];
        foreach ($data['lines'] as $l) {
            $cr = bcadd($cr, (string) $l->credit, 4);
            $dr = bcadd($dr, (string) $l->debit, 4);
            $rows[] = [cal_date($l->posted_at, true), $l->number, __('tx.'.$l->type), $l->description, $l->credit, $l->debit, $l->balance];
        }
        $closing = $data['closing'];
        $meta = [
            __('Account').': '.$account->name.' · #'.$account->number.($account->phone ? ' · '.$account->phone : ''),
            __('Currency').': '.$currency->code.' — '.$currency->name(),
            __('Period').': '.(cal_date($request->query('from')) ?: '…').' → '.cal_date($request->query('to') ?: now()),
            __('Closing balance').': '.money(ltrim($closing, '-')).' '.$currency->code.(bccomp($closing, '0', 4) === 0 ? '' : ' ('.(bccomp($closing, '0', 4) > 0 ? __('Credit') : __('Debit')).')'),
        ];

        return $this->table($format, __('Account statement').' '.$account->name.' '.$currency->code, $meta, [
            [__('Date'), 'l', 14], ['#', 'l', 7], [__('Type'), 'l', 11], [__('Description'), 'l', 29], [__('Credit'), 'r', 13], [__('Debit'), 'r', 13], [__('Balance'), 'r', 13],
        ], $rows, ['', '', '', __('Total'), $cr, $dr, $closing], [4, 5, 6], false, [4 => 'credit', 5 => 'debit', 6 => 'signed']);
    }

    public function journal(Request $request, string $format): Response
    {
        $format = $this->format($format);
        $f = $request->only(['q', 'type', 'user', 'date', 'from', 'to']);
        $f['status'] = $request->user()->can('transactions.view_voided') ? $request->query('status', 'posted') : 'posted';
        if (empty($f['date']) && empty($f['from']) && empty($f['q'])) {
            $f['date'] = now()->toDateString(); // the whole journal is too long for one paper: today unless asked
        }
        $rows = [];
        foreach (Journal::filtered($f)->limit(5000)->get()->reverse() as $tx) {
            $s = $tx->summary();
            $credit = $s['side'] === 'credit';
            $rows[] = [
                $tx->posted_at->cal(true), $tx->number, __('tx.'.$tx->type),
                ($s['account']?->name ?? '—').($s['other'] ? ' → '.$s['other']->name : ''),
                $s['pair'] ? trim(money($s['pair']['in']).' '.$s['pair']['in_currency'].' → '.money($s['pair']['out']).' '.$s['pair']['out_currency'].' '.$tx->description) : $tx->description,
                $s['pair'] ? '' : $s['currency'],
                $s['pair'] || ! $credit ? '' : $s['amount'],
                $s['pair'] || $credit ? '' : $s['amount'],
            ];
        }
        $meta = [__('Period').': '.(cal_date($f['date'] ?? '') ?: ((cal_date($f['from'] ?? '') ?: '…').' → '.cal_date(($f['to'] ?? '') ?: now()))), __('Transactions').': '.count($rows)];

        return $this->table($format, __('Journal'), $meta, [
            [__('Date'), 'l', 13], ['#', 'l', 6], [__('Type'), 'l', 10], [__('Account'), 'l', 20], [__('Description'), 'l', 23], [__('Currency'), 'l', 6], [__('Credit'), 'r', 11], [__('Debit'), 'r', 11],
        ], $rows, null, [6, 7], true, [6 => 'credit', 7 => 'debit']);
    }

    public function balances(Request $request, string $side, string $format): Response
    {
        $format = $this->format($format);
        abort_unless(in_array($side, ['debtors', 'creditors'], true), 404);
        $currency = Currency::query()->findOrFail((int) $request->query('c'));
        $list = Balances::rows($side === 'debtors' ? 'debit' : 'credit', $currency->id, (string) $request->query('grade', ''), trim((string) $request->query('q', '')), 5000);
        $total = '0';
        $rows = [];
        foreach ($list as $i => $r) {
            $total = bcadd($total, (string) $r->amount, 4);
            $rows[] = [$i + 1, $r->number, $r->name, __('account.'.$r->type), $r->phone, $r->grade, $r->amount];
        }
        $title = $side === 'debtors' ? __('Debtors') : __('Creditors');

        return $this->table($format, $title.' '.$currency->code, [__('Currency').': '.$currency->code.' — '.$currency->name(), __('Accounts').': '.count($rows)], [
            ['', 'l', 5], [__('No.'), 'l', 8], [__('Name'), 'l', 34], [__('Type'), 'l', 12], [__('Phone'), 'l', 18], [__('Grade'), 'l', 7], [__('Amount').' '.$currency->code, 'r', 16],
        ], $rows, ['', '', __('Total'), '', '', '', $total], [6], false, [6 => $side === 'debtors' ? 'debit' : 'credit']);
    }

    /** Last balance of each account in dollars, all its currencies added up at today's rates. */
    public function usdBalances(Request $request, string $format): Response
    {
        $format = $this->format($format);
        $d = UsdBalances::compute(['type' => $request->query('type'), 'side' => $request->query('side'), 'sort' => $request->query('sort'), 'q' => $request->query('q')]);
        $word = fn (string $net) => bccomp($net, '0', 2) === 0 ? '' : (bccomp($net, '0', 2) > 0 ? __('Credit') : __('Debit'));
        $rows = [];
        foreach ($d['accounts'] as $a) {
            $parts = implode(' · ', array_map(fn ($p) => (bccomp($p['amount'], '0', 4) > 0 ? '+' : '−').money(ltrim($p['amount'], '-'), 0).' '.$p['code'], $a['parts']));
            $rows[] = [$a['number'], $a['name'], __('account.'.$a['type']), $parts, $a['credit'], $a['debit'], $a['net'], $word($a['net'])];
        }
        $meta = [__('Date').': '.cal_date(now()), __('Accounts').': '.count($rows), __('Every balance valued at today\'s rate.').' '.__('All amounts in US dollars')];

        return $this->table($format, __('Final balances in dollars'), $meta, [
            [__('No.'), 'l', 8], [__('Account'), 'l', 24], [__('Type'), 'l', 9], [__('Balance in each currency'), 'l', 30], [__('Credit').' $', 'r', 12], [__('Debit').' $', 'r', 12], [__('Final balance').' $', 'r', 13], ['', 'l', 7],
        ], $rows, ['', __('Total'), '', '', $d['credit'], $d['debit'], $d['net'], $word($d['net'])], [4, 5, 6], true, [4 => 'credit', 5 => 'debit', 6 => 'signed', 7 => 'word']);
    }

    /** Account movements: what each account was credited and debited between two dates, per currency. */
    public function movement(Request $request, string $format): Response
    {
        $format = $this->format($format);
        $d = Movement::compute(['from' => $request->query('from'), 'to' => $request->query('to'), 'type' => $request->query('type'), 'currency' => $request->query('c'), 'q' => $request->query('q')]);
        $rows = [];
        foreach ($d['accounts'] as $a) {
            foreach ($a['rows'] as $i => $r) {
                // on paper the account is named once per block; in Excel on every row, so the sheet can be sorted and filtered
                $named = $format === 'xlsx' || $i === 0;
                $rows[] = [$named ? $a['number'] : '', $named ? $a['name'] : '', $named ? __('account.'.$a['type']) : '', $r['currency']->code, $r['credit'], $r['debit'], $r['net'],
                    bccomp($r['net'], '0', 4) === 0 ? '' : (bccomp($r['net'], '0', 4) > 0 ? __('Credit') : __('Debit')), $r['n']];
            }
        }
        foreach ($d['totals'] as $i => $t) {
            $rows[] = ['', __('Total').' '.$t['currency']->code, '', $t['currency']->code, $t['credit'], $t['debit'], $t['net'],
                bccomp($t['net'], '0', 4) === 0 ? '' : (bccomp($t['net'], '0', 4) > 0 ? __('Credit') : __('Debit')), $t['n']];
        }
        $meta = [__('Period').': '.cal_date($d['from']).' → '.cal_date($d['to']), __('Accounts').': '.$d['accounts']->count().' · '.__('Entries').': '.$d['count']];

        return $this->table($format, __('Account movements'), $meta, [
            [__('No.'), 'l', 8], [__('Account'), 'l', 26], [__('Type'), 'l', 9], [__('Currency'), 'l', 8], [__('Credit'), 'r', 13], [__('Debit'), 'r', 13], [__('Difference'), 'r', 13], ['', 'l', 6], [__('Entries'), 'r', 6],
        ], $rows, null, [4, 5, 6], false, [4 => 'credit', 5 => 'debit', 6 => 'signed', 7 => 'word'], $d['totals']->count());
    }

    public function cash(Request $request, string $format): Response
    {
        $format = $this->format($format);
        $d = Cash::compute($request->query('date') ?: now()->toDateString());
        $rows = $d['rows']->map(fn ($r) => [$r['currency']->code, $r['currency']->name(), $r['balance'], $r['in'], $r['out'], $r['usd']])->all();

        return $this->table($format, __('Cash'), [__('Date').': '.cal_date($d['day'])], [
            [__('Currency'), 'l', 10], [__('Name'), 'l', 22], [__('In the till'), 'r', 18], [__('In').' ↑', 'r', 16], [__('Out').' ↓', 'r', 16], ['USD', 'r', 18],
        ], $rows, ['', __('Total'), '', '', '', $d['totalUsd']], [2, 3, 4, 5], false, [3 => 'credit', 4 => 'debit']);
    }

    public function profit(Request $request, string $format): Response
    {
        $format = $this->format($format);
        $from = $request->query('from') ?: now()->startOfMonth()->toDateString();
        $to = $request->query('to') ?: now()->toDateString();
        $p = Profit::compute($from.' 00:00:00', $to.' 23:59:59');
        $rows = [
            [__('Exchange profit').' ('.$p['exchangeCount'].')', $p['exchange'], ''],
            [__('Hawala commissions'), $p['commission'], ''],
        ];
        if (bccomp($p['otherIncome'], '0', 4) !== 0) {
            $rows[] = [__('Other income'), $p['otherIncome'], ''];
        }
        foreach ($p['expenseBy'] as $id => $usd) {
            $rows[] = [__('Expenses').': '.($p['expenseAccounts'][$id]->name ?? ''), '', $usd];
        }

        return $this->table($format, __('Profit & loss'), [__('Period').': '.cal_date($from).' → '.cal_date($to), __('All amounts in US dollars')], [
            [__('Description'), 'l', 56], [__('Income'), 'r', 22], [__('Expenses'), 'r', 22],
        ], $rows, [__('Net profit'), $p['net'], ''], [1, 2], false, [1 => 'credit', 2 => 'debit']);
    }

    /** The slip of one transaction: a printable page, or ?pdf=1 for a PDF. ?w=80 for a receipt printer. */
    public function slip(Request $request, Transaction $transaction): Response
    {
        $tx = $transaction->load('lines.account', 'lines.currency', 'creator');
        $s = $tx->summary();
        $ref = $tx->reference_type && $tx->reference_id ? $tx->reference : null;
        $balance = null;
        if (! $s['pair'] && $s['account'] && ! $s['account']->is_system && ($cur = Currency::query()->where('code', $s['currency'])->first())) {
            $balance = [Lookups::balances($s['account'])[$cur->id] ?? '0', $cur->code];
        }
        $credit = $s['side'] === 'credit';
        $rtl = SetLocale::isRtl();
        $fields = [[__('Account'), ($s['account']?->name ?? '—').($s['account'] && ! $s['account']->is_system ? ' · #'.$s['account']->number : '')]];
        if ($s['other']) {
            $fields[] = [__('To account'), $s['other']->name.' · #'.$s['other']->number];
        }
        if ($ref instanceof Exchange) {
            $fields[] = [__('Rate'), $ref->rate ? rtrim(rtrim((string) $ref->rate, '0'), '.') : '—'];
        }
        if ($ref instanceof Hawala) {
            foreach ([[__('Hawala number'), $ref->number], [__('Sender'), trim($ref->sender_name.' '.$ref->sender_phone)], [__('Receiver'), trim($ref->receiver_name.' '.$ref->receiver_phone)],
                [__('From → to'), trim(($ref->origin ?? '').($rtl ? ' ← ' : ' → ').($ref->destination ?? ''), ' →←')], [__('Commission'), (float) $ref->commission ? money($ref->commission).' '.$s['currency'] : null]] as [$l, $v]) {
                if ($v) {
                    $fields[] = [$l, $v];
                }
            }
        }
        if ($tx->description) {
            $fields[] = [__('Description'), $tx->description];
        }
        $fields[] = [__('Recorded by'), $tx->creator?->name ?? '—'];
        $data = $this->company() + [
            'tx' => $tx, 's' => $s, 'balance' => $balance, 'narrow' => $request->query('w') === '80', 'fields' => $fields,
            'title' => __('tx.'.$tx->type), 'number' => '#'.$tx->number, 'credit' => $credit,
            'whatsapp' => ($a = WhatsApp::accountOf($tx)) ? WhatsApp::link($a->whatsapp ?: $a->phone, WhatsApp::transactionText($tx)) : null,
        ];
        if ($request->boolean('pdf')) {
            return Pdf::view('exports.slip-pdf', $data, __('Slip').' '.$tx->number, $data['narrow'] ? [80, 200] : 'A5', 'P', false);
        }

        return response()->view('exports.slip', $data);
    }

    /** Opens WhatsApp with the message about this transaction for its customer. */
    public function whatsapp(Transaction $transaction): Response
    {
        $tx = $transaction->load('lines.account', 'lines.currency');
        $a = WhatsApp::accountOf($tx);
        abort_unless($a, 404, __('This account has no WhatsApp number.'));

        return redirect()->away(WhatsApp::link($a->whatsapp ?: $a->phone, WhatsApp::transactionText($tx)));
    }
}
