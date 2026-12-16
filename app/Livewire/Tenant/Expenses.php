<?php

namespace App\Livewire\Tenant;

use App\Models\Account;
use App\Models\Currency;
use App\Models\Transaction;
use App\Services\Ledger\Posting;
use App\Support\Lookups;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Expenses extends Component
{
    use WithPagination;

    #[Url(as: 'm')]
    public string $month = '';

    public bool $showForm = false;

    public ?int $expenseAccountId = null;

    public ?int $currencyId = null;

    public string $amount = '';

    public string $description = '';

    public function mount(): void
    {
        $this->month = $this->month ?: now()->format('Y-m');
        $this->showForm = request()->boolean('new') && auth()->user()->can('expenses.create');
        $this->expenseAccountId = Account::system(Account::GENERAL_EXPENSE)->id;
        $this->currencyId = Lookups::currencies()->first()?->id;
    }

    public function save(Posting $posting): void
    {
        abort_unless(auth()->user()->can('expenses.create'), 403);
        $amount = parse_amount($this->amount);
        $this->validate(['expenseAccountId' => 'required|exists:accounts,id', 'currencyId' => 'required|exists:currencies,id', 'description' => 'required|string|max:500'],
            [], ['description' => __('description')]);
        if ($amount === '' || bccomp($amount, '0', 4) <= 0) {
            $this->addError('amount', __('Enter an amount greater than zero.'));

            return;
        }
        try {
            $tx = $posting->expense(Account::query()->findOrFail($this->expenseAccountId), Currency::query()->findOrFail($this->currencyId), $amount, $this->description);
        } catch (InvalidArgumentException $e) {
            $this->addError('amount', $e->getMessage());

            return;
        }
        $this->reset('amount', 'description');
        $this->dispatch('toast', message: __('Saved as #:n.', ['n' => $tx->number]));
    }

    public function render()
    {
        [$y, $m] = array_pad(explode('-', $this->month), 2, null);
        $start = now()->setDate((int) $y ?: now()->year, (int) $m ?: now()->month, 1)->startOfDay();
        $end = $start->copy()->endOfMonth();
        $expenseIds = Account::query()->where('type', 'expense')->pluck('id');

        $byAccount = DB::table('transaction_lines')->whereIn('account_id', $expenseIds)->where('status', 'posted')
            ->whereBetween('posted_at', [$start, $end])
            ->selectRaw('account_id, currency_id, SUM(debit) - SUM(credit) total')->groupBy('account_id', 'currency_id')->get();

        return view('livewire.tenant.expenses', [
            'txs' => Transaction::query()->withSummary()->where('status', 'posted')->where('type', 'expense')
                ->whereBetween('posted_at', [$start, $end])->orderByDesc('posted_at')->paginate(30),
            'byAccount' => $byAccount,
            'expenseAccounts' => Account::query()->where('type', 'expense')->where('is_active', true)->orderBy('name')->get(),
            'currencies' => Lookups::currencies(),
            'allCurrencies' => Lookups::currencies(false)->keyBy('id'),
            'start' => $start,
        ])->title(__('Expenses'));
    }
}
