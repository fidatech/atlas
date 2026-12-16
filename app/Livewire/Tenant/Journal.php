<?php

namespace App\Livewire\Tenant;

use App\Models\Transaction;
use App\Models\User;
use App\Services\Ledger\Posting;
use App\Support\Lookups;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Every transaction, newest first, with filters. */
class Journal extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $q = '';

    #[Url(except: '')]
    public string $type = '';

    #[Url(except: '')]
    public string $user = '';

    #[Url(except: '')]
    public string $date = '';

    #[Url(except: 'posted')]
    public string $status = 'posted';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function void(int $id): void
    {
        abort_unless(auth()->user()->can('transactions.void'), 403);
        $tx = Transaction::query()->findOrFail($id);
        app(Posting::class)->void($tx);
        $this->dispatch('toast', message: __('Transaction #:n deleted.', ['n' => $tx->number]));
    }

    public function restore(int $id): void
    {
        abort_unless(auth()->user()->can('transactions.void'), 403);
        $tx = Transaction::query()->findOrFail($id);
        app(Posting::class)->restore($tx);
        $this->dispatch('toast', message: __('Transaction #:n restored.', ['n' => $tx->number]));
    }

    /**
     * جمع and بنام of the customers, sarafs and banks on the chosen day (today if none) and the day before,
     * per currency with its dollar value, and the difference between the two days.
     *
     * @return array{day:Carbon, prev:Carbon, rows:list<array>, usd:array}
     */
    private function days(): array
    {
        $day = $this->date !== '' ? Carbon::parse($this->date)->startOfDay() : now()->startOfDay();
        $prev = $day->copy()->subDay();
        $sums = DB::table('transaction_lines as l')->join('accounts as a', 'a.id', '=', 'l.account_id')
            ->where('l.status', 'posted')->where('a.is_system', false)->whereIn('a.type', ['customer', 'saraf', 'bank'])
            ->whereBetween('l.posted_at', [$prev->toDateTimeString(), $day->copy()->endOfDay()->toDateTimeString()])
            ->when($this->user !== '', fn ($w) => $w->join('transactions as t', 't.id', '=', 'l.transaction_id')->where('t.created_by', $this->user))
            ->selectRaw('l.currency_id, DATE(l.posted_at) d, SUM(l.credit) cr, SUM(l.debit) dr')
            ->groupBy('l.currency_id', 'd')->get();
        $currencies = Lookups::currencies(false)->keyBy('id');
        $zero = ['cr' => '0', 'dr' => '0', 'bal' => '0'];
        $usd = ['today' => $zero, 'prev' => $zero, 'diff' => $zero];
        $rows = [];
        foreach ($sums->groupBy('currency_id') as $cid => $list) {
            if (! ($c = $currencies[$cid] ?? null)) {
                continue;
            }
            $pick = function (Carbon $d) use ($list) {
                $r = $list->firstWhere('d', $d->toDateString());
                $cr = (string) ($r->cr ?? '0');
                $dr = (string) ($r->dr ?? '0');

                return ['cr' => $cr, 'dr' => $dr, 'bal' => bcsub($cr, $dr, 4)];
            };
            $t = $pick($day);
            $p = $pick($prev);
            $d = ['cr' => bcsub($t['cr'], $p['cr'], 4), 'dr' => bcsub($t['dr'], $p['dr'], 4), 'bal' => bcsub($t['bal'], $p['bal'], 4)];
            $rows[] = ['currency' => $c, 'today' => $t, 'prev' => $p, 'diff' => $d];
            foreach (['today' => $t, 'prev' => $p, 'diff' => $d] as $k => $v) {
                foreach (['cr', 'dr', 'bal'] as $f) {
                    $usd[$k][$f] = bcadd($usd[$k][$f], $c->toUsd($v[$f]), 4);
                }
            }
        }
        usort($rows, fn ($a, $b) => [$a['currency']->is_base ? 0 : 1, $a['currency']->sort] <=> [$b['currency']->is_base ? 0 : 1, $b['currency']->sort]);

        return ['day' => $day, 'prev' => $prev, 'rows' => $rows, 'usd' => $usd];
    }

    /** The journal query, shared with the PDF and Excel exports. Keys: q, type, user, date, from, to, status. */
    public static function filtered(array $f)
    {
        $q = trim((string) ($f['q'] ?? ''));
        $from = ($f['date'] ?? '') ?: ($f['from'] ?? '');
        $to = ($f['date'] ?? '') ?: ($f['to'] ?? '');

        return Transaction::query()->withSummary()
            ->where('status', ($f['status'] ?? 'posted') === 'voided' ? 'voided' : 'posted')
            ->when(($f['type'] ?? '') !== '', fn ($w) => $w->where('type', $f['type']))
            ->when(($f['user'] ?? '') !== '', fn ($w) => $w->where('created_by', $f['user']))
            ->when($from !== '', fn ($w) => $w->where('posted_at', '>=', $from.' 00:00:00'))
            ->when($to !== '', fn ($w) => $w->where('posted_at', '<=', $to.' 23:59:59'))
            ->when($q !== '', fn ($w) => $w->where(fn ($w) => ctype_digit($q) ? $w->where('number', $q)->orWhere('description', 'like', "%{$q}%") : $w->where('description', 'like', "%{$q}%")))
            ->orderByDesc('posted_at')->orderByDesc('id');
    }

    public function render()
    {
        $canVoided = auth()->user()->can('transactions.view_voided');
        $q = trim($this->q);

        $txs = self::filtered(['q' => $q, 'type' => $this->type, 'user' => $this->user, 'date' => $this->date,
            'status' => $canVoided && $this->status === 'voided' ? 'voided' : 'posted'])->paginate(30);

        return view('livewire.tenant.journal', [
            'txs' => $txs,
            'days' => $this->days(),
            'types' => ['deposit', 'withdrawal', 'transfer', 'exchange', 'hawala_out', 'hawala_in', 'expense', 'legacy'],
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
            'canVoided' => $canVoided,
        ])->title(__('Journal'));
    }
}
