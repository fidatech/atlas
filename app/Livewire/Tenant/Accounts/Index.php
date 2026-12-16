<?php

namespace App\Livewire\Tenant\Accounts;

use App\Models\Account;
use App\Support\Lookups;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $q = '';

    #[Url(except: '')]
    public string $type = '';

    #[Url(except: '')]
    public string $grade = '';

    #[Url(except: false)]
    public bool $inactive = false;

    public function updated($field): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $q = trim(parse_amount($this->q) !== '' && ctype_digit(parse_amount($this->q)) ? parse_amount($this->q) : $this->q);

        $accounts = Account::query()
            ->with('grade')
            ->where(fn ($w) => $w->where('is_system', false)->orWhereIn('system_key', [Account::CASH, Account::WALK_IN]))
            ->where('is_active', ! $this->inactive)
            ->when($this->type !== '', fn ($w) => $w->where('type', $this->type))
            ->when($this->grade !== '', fn ($w) => $w->where('grade_id', $this->grade))
            ->when($q !== '', fn ($w) => $w->where(function ($w) use ($q) {
                if (ctype_digit($q)) {
                    $w->where('number', $q)->orWhere('phone', 'like', "%{$q}%");
                }
                $w->orWhere('name', 'like', "%{$q}%");
            }))
            ->orderByRaw('is_system desc')
            ->orderBy('name')
            ->paginate(30);

        $balances = DB::table('account_balances')->whereIn('account_id', $accounts->pluck('id'))->where('line_count', '!=', 0)
            ->get()->groupBy('account_id');
        $currencies = Lookups::currencies(false)->keyBy('id');

        return view('livewire.tenant.accounts.index', [
            'accounts' => $accounts,
            'balances' => $balances,
            'currencies' => $currencies,
            'grades' => Lookups::grades(),
            'types' => ['customer', 'saraf', 'bank', 'expense', 'income'],
        ])->title(__('Accounts'));
    }
}
