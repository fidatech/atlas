<?php

namespace App\Livewire\Tenant;

use App\Models\Account;
use App\Models\Currency;
use App\Models\Transaction;
use App\Services\Ledger\Posting;
use App\Support\Lookups;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Expenses: what was spent in a period, by type and currency, and a dialog to record a new one. */
class Expenses extends Component
{
    use WithPagination;

    /** today, 7, month, last, custom */
    #[Url(except: 'month')]
    public string $period = 'month';

    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    #[Url(except: '')]
    public string $type = '';

    #[Url(as: 'c', except: '')]
    public string $currency = '';

    #[Url(except: '')]
    public string $q = '';

    public bool $showForm = false;

    public ?int $expenseAccountId = null;

    public ?int $currencyId = null;

    public string $amount = '';

    public string $description = '';

    public string $date = '';

    public function mount(): void
    {
        if (request()->boolean('new') && auth()->user()->can('expenses.create')) {
            $this->open();
        }
    }

    #[On('open-expense')]
    public function open(): void
    {
        abort_unless(auth()->user()->can('expenses.create'), 403);
        $this->resetErrorBag();
        $this->reset('amount', 'description');
        $this->expenseAccountId ??= Account::system(Account::GENERAL_EXPENSE)->id;
        $this->currencyId ??= Lookups::currencies()->first()?->id;
        $this->date = now()->toDateString();
        $this->showForm = true;
    }

    public function close(): void
    {
        $this->resetErrorBag();
        $this->showForm = false;
    }

    public function custom(): void
    {
        [$from, $to] = $this->range();
        $this->from = $from->toDateString();
        $this->to = $to->toDateString();
        $this->period = 'custom';
        $this->resetPage();
    }

    public function updated(string $name): void
    {
        if (in_array($name, ['from', 'to'], true)) {
            $this->period = 'custom';
        }
        if (in_array($name, ['period', 'from', 'to', 'type', 'currency', 'q'], true)) {
            $this->resetPage();
        }
    }

    public function save(Posting $posting, bool $again = false): void
    {
        abort_unless(auth()->user()->can('expenses.create'), 403);
        $amount = parse_amount($this->amount);
        $this->validate([
            'expenseAccountId' => 'required|exists:accounts,id', 'currencyId' => 'required|exists:currencies,id', 'description' => 'required|string|max:500',
            'date' => ['required', 'date', 'before_or_equal:'.now()->addDay()->toDateString()],
        ], [], ['description' => __('description'), 'date' => __('date')]);
        if ($amount === '' || bccomp($amount, '0', 4) <= 0) {
            $this->addError('amount', __('Enter an amount greater than zero.'));

            return;
        }
        // an expense of an earlier day keeps that day, with the time of saving
        $at = Carbon::parse($this->date);
        $at = $at->isToday() || $at->isFuture() ? now() : $at->setTimeFrom(now());
        try {
            $tx = $posting->expense(Account::query()->findOrFail($this->expenseAccountId), Currency::query()->findOrFail($this->currencyId), $amount, $this->description, $at);
        } catch (InvalidArgumentException $e) {
            $this->addError('amount', $e->getMessage());

            return;
        }
        $this->reset('amount', 'description');
        $this->showForm = $again;
        $this->dispatch('toast', message: __('Saved as #:n.', ['n' => $tx->number]));
    }

    public function void(int $id, Posting $posting): void
    {
        abort_unless(auth()->user()->can('transactions.void'), 403);
        $tx = Transaction::query()->where('type', 'expense')->findOrFail($id);
        $posting->void($tx, 'deleted from expenses');
        $this->dispatch('toast', message: __('Transaction #:n deleted.', ['n' => $tx->number]));
    }

    /** @return array{0:Carbon,1:Carbon} */
    private function range(): array
    {
        $parse = function (string $d, Carbon $fallback): Carbon {
            try {
                return $d === '' ? $fallback : Carbon::parse($d);
            } catch (\Throwable) {
                return $fallback;
            }
        };

        return match ($this->period) {
            'today' => [now()->startOfDay(), now()->endOfDay()],
            '7' => [now()->subDays(6)->startOfDay(), now()->endOfDay()],
            'last' => [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()],
            'custom' => [$parse($this->from, now()->startOfMonth())->startOfDay(), $parse($this->to, now())->endOfDay()],
            default => [now()->startOfMonth(), now()->endOfDay()],
        };
    }

    public function render()
    {
        [$start, $end] = $this->range();
        $range = [$start->toDateTimeString(), $end->toDateTimeString()];
        $accounts = Account::query()->where('type', 'expense')->orderBy('name')->get(['id', 'name', 'is_active'])->keyBy('id');
        $all = Lookups::currencies(false)->keyBy('id');
        $q = trim($this->q);
        $typeId = $this->type !== '' ? (int) $this->type : null;
        $curId = $this->currency !== '' ? (int) $this->currency : null;

        $sums = DB::table('transaction_lines as l')->join('transactions as t', 't.id', '=', 'l.transaction_id')
            ->whereIn('l.account_id', $accounts->keys())->where('l.status', 'posted')->where('t.type', 'expense')->whereBetween('l.posted_at', $range)
            ->when($typeId, fn ($w) => $w->where('l.account_id', $typeId))
            ->when($curId, fn ($w) => $w->where('l.currency_id', $curId))
            ->when($q !== '', fn ($w) => $w->where('t.description', 'like', "%{$q}%"))
            ->selectRaw('l.account_id, l.currency_id, SUM(l.debit) - SUM(l.credit) total, COUNT(DISTINCT t.id) n')->groupBy('l.account_id', 'l.currency_id')->get();

        $usd = fn ($r) => isset($all[$r->currency_id]) ? (float) $all[$r->currency_id]->toUsd((string) $r->total) : 0.0;
        $byType = $sums->groupBy('account_id')->map(fn ($g, $id) => [
            'name' => $accounts[$id]->name ?? '—', 'id' => $id, 'usd' => $g->sum($usd), 'n' => (int) $g->sum('n'),
            'amounts' => $g->map(fn ($r) => money($r->total, 0).' '.($all[$r->currency_id]->code ?? ''))->implode(' · '),
        ])->sortByDesc('usd')->values();
        $byCurrency = $sums->groupBy('currency_id')->map(fn ($g, $id) => ['currency' => $all[$id] ?? null, 'total' => (string) $g->sum('total'), 'n' => (int) $g->sum('n')])
            ->filter(fn ($r) => $r['currency'])->sortByDesc(fn ($r) => (float) $r['currency']->toUsd($r['total']))->values();

        $txs = Transaction::query()->withSummary()->where('status', 'posted')->where('type', 'expense')->whereBetween('posted_at', $range)
            ->when($typeId || $curId, fn ($w) => $w->whereHas('lines', fn ($l) => $l
                ->when($typeId, fn ($x) => $x->where('account_id', $typeId))->when($curId, fn ($x) => $x->where('currency_id', $curId))))
            ->when($q !== '', fn ($w) => $w->where('description', 'like', "%{$q}%"))
            ->orderByDesc('posted_at')->orderByDesc('id')->paginate(30);

        return view('livewire.tenant.expenses', [
            'txs' => $txs, 'byType' => $byType, 'byCurrency' => $byCurrency,
            'totalUsd' => $byType->sum('usd'), 'count' => (int) $byType->sum('n'),
            'expenseAccounts' => $accounts, 'currencies' => Lookups::currencies(),
            'start' => $start, 'end' => $end,
            'filtered' => $typeId || $curId || $q !== '',
        ])->title(__('Expenses'));
    }
}
