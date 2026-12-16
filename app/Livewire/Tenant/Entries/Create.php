<?php

namespace App\Livewire\Tenant\Entries;

use App\Models\Account;
use App\Models\Currency;
use App\Models\Transaction;
use App\Services\Ledger\Posting;
use App\Support\Lookups;
use App\Support\WhatsApp;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use Livewire\Attributes\Url;
use Livewire\Component;

/** جمع / بنام entry and account-to-account transfer. Also edits a simple entry (void + repost). */
class Create extends Component
{
    #[Url]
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

    public function mount(): void
    {
        $this->side = request('side') === 'debit' ? 'debit' : 'credit';
        $this->mode = request('mode') === 'transfer' ? 'transfer' : 'entry';
        $this->accountId = request()->integer('account') ?: null;
        $this->currencyId = request()->integer('c') ?: Lookups::currencies()->first()?->id;
        $this->date = now()->format('Y-m-d\TH:i');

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
        }
    }

    public function save(Posting $posting)
    {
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

        return view('livewire.tenant.entries.create', compact('account', 'to', 'balance', 'after', 'currencies'))
            ->title($this->editId ? __('Edit entry') : ($this->mode === 'transfer' ? __('Transfer') : __('New entry')))
            ->layoutData(['back' => $account ? route('accounts.show', $account) : route('dashboard')]);
    }
}
