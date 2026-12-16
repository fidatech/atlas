<?php

namespace App\Livewire\Tenant\Hawalas;

use App\Models\Account;
use App\Models\Hawala;
use App\Services\Ledger\Posting;
use App\Support\Lookups;
use InvalidArgumentException;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    #[Url]
    public string $tab = 'in';      // in, out, all

    #[Url(except: '')]
    public string $q = '';

    public ?int $payId = null;

    public string $payFunding = 'cash';

    public ?int $payAccountId = null;

    public function mount(): void
    {
        if ($this->tab === 'pending') {
            $this->tab = 'in';
        }
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    public function startPay(int $id): void
    {
        $this->payId = $id;
        $this->payFunding = 'cash';
        $this->payAccountId = null;
    }

    public function pay(Posting $posting): void
    {
        abort_unless(auth()->user()->can('hawalas.pay'), 403);
        $h = Hawala::query()->findOrFail($this->payId);
        try {
            $posting->payHawala($h, $this->payFunding, $this->payAccountId ? Account::query()->find($this->payAccountId) : null);
        } catch (InvalidArgumentException $e) {
            $this->addError('pay', $e->getMessage());

            return;
        }
        Lookups::forgetCounters();
        $this->payId = null;
        $this->dispatch('toast', message: $h->direction === 'in' ? __('Hawala paid.') : __('Hawala confirmed.'));
    }

    public function cancel(int $id, Posting $posting): void
    {
        abort_unless(auth()->user()->can('hawalas.cancel'), 403);
        $posting->cancelHawala(Hawala::query()->findOrFail($id), 'hawala cancelled');
        Lookups::forgetCounters();
        $this->dispatch('toast', message: __('Hawala cancelled.'));
    }

    public function render()
    {
        $q = trim($this->q);
        $hawalas = Hawala::query()->with('partner:id,name,number', 'customer:id,name', 'currency:id,code')
            ->when($this->tab === 'in', fn ($w) => $w->where('direction', 'in')->where('status', 'pending'))
            ->when($this->tab === 'out', fn ($w) => $w->where('direction', 'out')->where('status', 'pending'))
            ->when($q !== '', fn ($w) => $w->where(fn ($w) => $w->where('number', $q)->orWhere('sender_name', 'like', "%{$q}%")
                ->orWhere('receiver_name', 'like', "%{$q}%")->orWhere('receiver_phone', 'like', "%{$q}%")))
            ->orderByDesc('posted_at')->orderByDesc('id')
            ->paginate(30);

        return view('livewire.tenant.hawalas.index', [
            'hawalas' => $hawalas,
            'counts' => Hawala::query()->where('status', 'pending')->selectRaw('direction, count(*) n')->groupBy('direction')->pluck('n', 'direction'),
            'paying' => $this->payId ? Hawala::query()->with('currency', 'partner')->find($this->payId) : null,
            'payAccount' => $this->payAccountId ? Account::query()->find($this->payAccountId) : null,
        ])->title(__('Hawala'));
    }
}
