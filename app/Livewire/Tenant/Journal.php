<?php

namespace App\Livewire\Tenant;

use App\Models\Transaction;
use App\Models\User;
use App\Services\Ledger\Posting;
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

    public function render()
    {
        $canVoided = auth()->user()->can('transactions.view_voided');
        $q = trim($this->q);

        $txs = Transaction::query()->withSummary()
            ->where('status', $canVoided && $this->status === 'voided' ? 'voided' : 'posted')
            ->when($this->type !== '', fn ($w) => $w->where('type', $this->type))
            ->when($this->user !== '', fn ($w) => $w->where('created_by', $this->user))
            ->when($this->date !== '', fn ($w) => $w->whereBetween('posted_at', [$this->date.' 00:00:00', $this->date.' 23:59:59']))
            ->when($q !== '', fn ($w) => $w->where(fn ($w) => ctype_digit($q) ? $w->where('number', $q)->orWhere('description', 'like', "%{$q}%") : $w->where('description', 'like', "%{$q}%")))
            ->orderByDesc('posted_at')->orderByDesc('id')
            ->paginate(30);

        return view('livewire.tenant.journal', [
            'txs' => $txs,
            'types' => ['deposit', 'withdrawal', 'transfer', 'exchange', 'hawala_out', 'hawala_in', 'expense', 'legacy'],
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
            'canVoided' => $canVoided,
        ])->title(__('Journal'));
    }
}
