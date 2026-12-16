<?php

namespace App\Livewire\Tenant\Entries;

use App\Models\Account;
use App\Models\Currency;
use App\Models\Transaction;
use App\Services\Ledger\Posting;
use App\Support\Lookups;
use App\Support\WhatsApp;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Livewire\Component;

/**
 * Transactions: today's transactions in a table, and the forms in dialogs: credit (جمع), debit (بنام),
 * transfer, and "multiple entries" (many credits and debits of one date saved together).
 * Also edits a simple entry (void + repost).
 */
class Create extends Component
{
    /** '', entry, transfer, multi */
    public string $modal = '';

    public string $mode = 'entry';     // entry, transfer

    public string $side = 'credit';    // credit = جمع, debit = بنام

    public ?int $accountId = null;

    public ?int $toAccountId = null;

    public ?int $currencyId = null;

    public string $amount = '';

    public bool $cash = true;

    public string $description = '';

    public string $date = '';

    public ?int $editId = null;

    public ?array $last = null;

    // multiple entries
    public string $multiDate = '';

    public bool $multiCash = true;

    /** @var list<array{key:string,account:?int,side:string,amount:string,currency:?int,description:string}> */
    public array $rows = [];

    public function mount(): void
    {
        $this->side = request('side') === 'debit' ? 'debit' : 'credit';
        $this->mode = request('mode') === 'transfer' ? 'transfer' : 'entry';
        $this->accountId = request()->integer('account') ?: null;
        $this->currencyId = request()->integer('c') ?: Lookups::currencies()->first()?->id;
        $this->date = now()->format('Y-m-d\TH:i');
        // links such as /entry?side=debit&account=5 open the form straight away
        if (request()->hasAny(['side', 'mode', 'account']) && auth()->user()->can('transactions.create')) {
            $this->modal = request('mode') === 'multi' ? 'multi' : $this->mode;
            if ($this->modal === 'multi') {
                $this->open('multi');
            }
        }

        if ($id = request()->integer('edit')) {
            abort_unless(auth()->user()->can('transactions.edit'), 403);
            $tx = Transaction::query()->with('lines.account')->findOrFail($id);
            abort_unless($tx->status === Transaction::POSTED && in_array($tx->type, ['deposit', 'withdrawal'], true) && $tx->lines->count() === 2, 422);
            $main = $tx->lines->first(fn ($l) => ! $l->account->is_system) ?? $tx->lines->first();
            $other = $tx->lines->first(fn ($l) => $l->id !== $main->id);
            $this->editId = $tx->id;
            $this->accountId = $main->account_id;
            $this->currencyId = $main->currency_id;
            $this->side = bccomp((string) $main->credit, '0', 4) > 0 ? 'credit' : 'debit';
            $this->amount = money($this->side === 'credit' ? $main->credit : $main->debit, 4);
            $this->cash = $other->account->system_key === Account::CASH;
            $this->description = (string) $tx->description;
            $this->date = $tx->posted_at->format('Y-m-d\TH:i');
            $this->mode = 'entry';
            $this->modal = 'entry';
        }
    }

    /** Open a form: credit, debit, transfer or multi. */
    public function open(string $what): void
    {
        abort_unless(auth()->user()->can('transactions.create'), 403);
        $this->resetErrorBag();
        if ($what === 'multi') {
            $this->multiDate = now()->toDateString();
            $this->multiCash = true;
            $this->rows = [$this->blankRow(), $this->blankRow()];
            $this->modal = 'multi';

            return;
        }
        $this->reset('editId', 'amount', 'description', 'accountId', 'toAccountId');
        $this->cash = true;
        $this->mode = $what === 'transfer' ? 'transfer' : 'entry';
        $this->side = $what === 'debit' ? 'debit' : 'credit';
        $this->date = now()->format('Y-m-d\TH:i');
        $this->modal = $this->mode;
    }

    public function close(): void
    {
        $this->resetErrorBag();
        $this->reset('modal', 'editId', 'amount', 'description', 'rows');
    }

    private function blankRow(?array $like = null): array
    {
        return ['key' => Str::random(6), 'account' => null, 'side' => $like['side'] ?? 'credit', 'amount' => '',
            'currency' => $like['currency'] ?? ($this->currencyId ?: Lookups::currencies()->first()?->id), 'description' => ''];
    }

    public function addRow(): void
    {
        if (count($this->rows) < 50) {
            $this->rows[] = $this->blankRow($this->rows ? end($this->rows) : null);
        }
    }

    public function removeRow(int $i): void
    {
        unset($this->rows[$i]);
        $this->rows = array_values($this->rows) ?: [$this->blankRow()];
        $this->resetErrorBag();
    }

    /** A back-dated entry keeps the chosen day with the time of saving, so the order of the day is kept. */
    private function when(string $date): Carbon
    {
        $at = Carbon::parse($date);

        return $at->isToday() || $at->isFuture() ? now() : $at->setTimeFrom(now());
    }

    public function saveMulti(Posting $posting): void
    {
        abort_unless(auth()->user()->can('transactions.create'), 403);
        $this->resetErrorBag();
        // rows left completely empty are ignored
        $rows = array_filter($this->rows, fn ($r) => ($r['account'] ?? null) || trim((string) ($r['amount'] ?? '')) !== '' || trim((string) ($r['description'] ?? '')) !== '');
        $this->validate(['multiDate' => ['required', 'date', 'before_or_equal:'.now()->addDay()->toDateString()]], [], ['multiDate' => __('date')]);
        if (! $rows) {
            $this->addError('rows', __('Fill at least one row.'));

            return;
        }
        $accounts = Account::query()->whereIn('id', array_filter(array_column($rows, 'account')))->get()->keyBy('id');
        $currencies = Lookups::currencies()->keyBy('id');
        $clean = [];
        foreach ($rows as $i => $r) {
            $amount = parse_amount((string) $r['amount']);
            if (! isset($accounts[$r['account'] ?? 0])) {
                $this->addError("rows.$i.account", __('Choose an account.'));
            }
            if ($amount === '' || bccomp($amount, '0', 4) <= 0) {
                $this->addError("rows.$i.amount", __('Enter an amount greater than zero.'));
            }
            if (! isset($currencies[$r['currency'] ?? 0])) {
                $this->addError("rows.$i.currency", __('Choose a currency.'));
            }
            if (! in_array($r['side'], ['credit', 'debit'], true)) {
                $this->addError("rows.$i.side", __('Choose credit or debit.'));
            }
            if (mb_strlen((string) $r['description']) > 500) {
                $this->addError("rows.$i.description", __('The description is too long.'));
            }
            $clean[$i] = $amount;
        }
        if ($this->getErrorBag()->isNotEmpty()) {
            return;
        }

        $at = $this->when($this->multiDate);
        $failed = null;
        try {
            // all rows or none: a row the ledger refuses undoes the ones before it
            DB::transaction(function () use ($rows, $clean, $accounts, $currencies, $posting, $at, &$failed) {
                foreach ($rows as $i => $r) {
                    $failed = $i;
                    $posting->entry($accounts[$r['account']], $currencies[$r['currency']], $clean[$i], $r['side'], $this->multiCash, trim((string) $r['description']) ?: null, $at->copy());
                }
            });
        } catch (InvalidArgumentException $e) {
            $this->addError("rows.$failed.amount", $e->getMessage());

            return;
        }

        $n = count($rows);
        $this->close();
        $this->last = null;
        $this->dispatch('toast', message: trans_choice(':count entry saved.|:count entries saved.', $n, ['count' => $n]));
    }

    public function save(Posting $posting, bool $again = false)
    {
        abort_unless(auth()->user()->can($this->editId ? 'transactions.edit' : 'transactions.create'), 403);
        $amount = parse_amount($this->amount);
        $this->validate([
            'accountId' => ['required', 'exists:accounts,id'],
            'toAccountId' => [$this->mode === 'transfer' ? 'required' : 'nullable', 'exists:accounts,id', 'different:accountId'],
            'currencyId' => ['required', 'exists:currencies,id'],
            'amount' => ['required', function ($a, $v, $fail) use ($amount) {
                if ($amount === '' || bccomp($amount, '0', 4) <= 0) {
                    $fail(__('Enter an amount greater than zero.'));
                }
            }],
            'description' => ['nullable', 'string', 'max:500'],
            'date' => ['required', 'date', 'before_or_equal:'.now()->addDay()->toDateString()],
        ], [], ['accountId' => __('account'), 'toAccountId' => __('receiving account')]);

        $account = Account::query()->findOrFail($this->accountId);
        $currency = Currency::query()->findOrFail($this->currencyId);
        $postedAt = Carbon::parse($this->date);
        if ($postedAt->isSameMinute(now()) || $postedAt->gt(now())) {
            $postedAt = now();
        }

        try {
            if ($this->editId) {
                $tx = $posting->editEntry(Transaction::query()->findOrFail($this->editId), $account, $currency, $amount, $this->side, $this->cash, $this->description ?: null, $postedAt);
                session()->flash('ok', __('Transaction updated (#:n).', ['n' => $tx->number]));

                return $this->redirectRoute('accounts.show', ['account' => $account, 'c' => $currency->id], navigate: true);
            }

            if ($this->mode === 'transfer') {
                $to = Account::query()->findOrFail($this->toAccountId);
                $tx = $posting->transfer($account, $to, $currency, $amount, $this->description ?: null, $postedAt);
            } else {
                $tx = $posting->entry($account, $currency, $amount, $this->side, $this->cash, $this->description ?: null, $postedAt);
            }
        } catch (InvalidArgumentException $e) {
            $this->addError('amount', $e->getMessage());

            return null;
        }

        $this->last = ['id' => $tx->id, 'wa' => (bool) WhatsApp::number($account->whatsapp ?: $account->phone), 'number' => $tx->number, 'account' => $account->id, 'name' => $account->name, 'currency' => $currency->id];
        $this->dispatch('toast', message: __('Saved as #:n.', ['n' => $tx->number]));
        $this->reset('amount', 'description');
        $this->date = now()->format('Y-m-d\TH:i');
        if (! $again) {
            $this->modal = '';
        }

        return null;
    }

    public function render()
    {
        $account = $this->accountId ? Account::query()->find($this->accountId) : null;
        $to = $this->toAccountId ? Account::query()->find($this->toAccountId) : null;
        $balance = $account ? (Lookups::balances($account)[$this->currencyId] ?? '0') : null;
        $amount = parse_amount($this->amount) ?: '0';
        $after = null;
        if ($account) {
            $delta = $this->mode === 'transfer' || $this->side === 'debit' ? bcmul($amount, '-1', 4) : $amount;
            $after = bcadd($balance, $delta, 4);
        }
        $currencies = Lookups::currencies();
        $today = Transaction::query()->withSummary()->where('status', Transaction::POSTED)->where('posted_at', '>=', now()->startOfDay())
            ->orderByDesc('posted_at')->orderByDesc('id')->limit(300)->get();
        $rowAccounts = $this->modal === 'multi'
            ? Account::query()->whereIn('id', array_filter(array_column($this->rows, 'account')))->get(['id', 'name', 'number'])->keyBy('id') : collect();

        return view('livewire.tenant.entries.create', compact('account', 'to', 'balance', 'after', 'currencies', 'today', 'rowAccounts'))
            ->title(__('Transactions'))
            ->layoutData(['back' => route('dashboard')]);
    }
}
