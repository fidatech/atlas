<?php

namespace App\Livewire\Tenant\Accounts;

use App\Models\Account;
use App\Support\Lookups;
use Illuminate\Validation\Rule;
use Livewire\Component;

class Form extends Component
{
    public ?Account $account = null;

    public string $name = '';

    public string $type = 'customer';

    public ?string $number = null;

    public ?string $phone = null;

    public ?string $whatsapp = null;

    public ?string $address = null;

    public ?string $grade_id = null;

    public ?string $notes = null;

    public bool $is_active = true;

    public function mount(?Account $account = null): void
    {
        if ($account?->exists) {
            abort_if($account->is_system, 403);
            $this->account = $account;
            $this->fill($account->only(['name', 'type', 'phone', 'whatsapp', 'address', 'notes', 'is_active']));
            $this->number = (string) $account->number;
            $this->grade_id = $account->grade_id ? (string) $account->grade_id : null;
        } else {
            $this->type = in_array(request('type'), ['customer', 'saraf', 'bank', 'expense', 'income'], true) ? request('type') : 'customer';
            $this->number = (string) $this->nextNumber();
        }
    }

    private function nextNumber(): int
    {
        // Numbers below 900000 are for people; 900001+ are Atlas's own internal accounts.
        return (int) Account::query()->where('number', '<', 900000)->max('number') + 1;
    }

    public function save()
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::in(['customer', 'saraf', 'bank', 'expense', 'income'])],
            'number' => ['required', 'integer', 'min:2', 'max:899999', Rule::unique('accounts', 'number')->ignore($this->account?->id)],
            'phone' => ['nullable', 'string', 'max:50'],
            'whatsapp' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:255'],
            'grade_id' => ['nullable', 'exists:account_grades,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['boolean'],
        ]);
        $data['grade_id'] = $data['grade_id'] ?: null;

        if ($this->account) {
            $this->account->update($data);
            activity('accounts')->performedOn($this->account)->log('updated');
            $account = $this->account;
        } else {
            $account = Account::query()->create($data + ['created_by' => auth()->id()]);
            activity('accounts')->performedOn($account)->log('created');
        }

        session()->flash('ok', __('Account saved.'));

        return $this->redirectRoute('accounts.show', $account, navigate: true);
    }

    public function render()
    {
        return view('livewire.tenant.accounts.form', ['grades' => Lookups::grades()])
            ->title($this->account ? __('Edit account') : __('New account'))
            ->layoutData(['back' => $this->account ? route('accounts.show', $this->account) : route('accounts.index')]);
    }
}
