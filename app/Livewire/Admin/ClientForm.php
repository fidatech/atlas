<?php

namespace App\Livewire\Admin;

use App\Models\Plan;
use App\Models\Setting;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Tenancy\TenantSetup;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Throwable;

/** New client: creates its own database, the standard accounts/roles/currencies, the owner user and a trial. */
#[Layout('layouts::admin')]
class ClientForm extends Component
{
    public string $id = '';

    public string $name = '';

    public string $domain = '';

    public string $locale = 'ps';

    public ?string $planId = null;

    public int $trialDays = 14;

    public string $ownerName = '';

    public string $ownerEmail = '';

    public string $ownerPassword = '';

    public function updatedId(): void
    {
        $this->id = strtolower(preg_replace('/[^a-z0-9]+/i', '', $this->id));
        if ($this->id && ($base = config('atlas.client_domain'))) {
            $this->domain = $this->id.'.'.$base;
        }
    }

    public function save()
    {
        $this->validate([
            'id' => ['required', 'alpha_num', 'min:2', 'max:30', Rule::unique('tenants', 'id')],
            'name' => 'required|string|max:150',
            'domain' => ['required', 'string', 'max:190', Rule::unique('domains', 'domain')],
            'locale' => 'required|in:ps,fa,en',
            'planId' => 'nullable|exists:plans,id',
            'trialDays' => 'required|integer|min:0|max:365',
            'ownerName' => 'required|string|max:100',
            'ownerEmail' => 'required|email|max:150',
            'ownerPassword' => 'required|string|min:8',
        ]);

        try {
            $tenant = Tenant::query()->create(['id' => $this->id, 'name' => $this->name, 'status' => 'active', 'locale' => $this->locale]);
            $tenant->domains()->create(['domain' => strtolower($this->domain)]);
            $tenant->run(function () {
                app(TenantSetup::class)->run(true);
                Setting::put('company_name', $this->name);
                Setting::put('locale', $this->locale);
                $owner = User::query()->create(['name' => $this->ownerName, 'email' => $this->ownerEmail, 'password' => $this->ownerPassword, 'locale' => $this->locale, 'is_active' => true]);
                $owner->assignRole('Owner');
            });
            Subscription::query()->create([
                'tenant_id' => $tenant->id, 'plan_id' => $this->planId, 'status' => 'trial',
                'starts_at' => now(), 'trial_ends_at' => now()->addDays($this->trialDays)->endOfDay(),
            ]);
        } catch (Throwable $e) {
            report($e);
            $this->addError('id', __('The client could not be created: :e', ['e' => $e->getMessage()]));

            return null;
        }

        session()->flash('ok', __('Client created.'));

        return $this->redirectRoute('admin.clients.show', $tenant, navigate: true);
    }

    public function render()
    {
        return view('livewire.admin.client-form', ['plans' => Plan::query()->where('is_active', true)->get()])
            ->title(__('New client'))->layoutData(['back' => route('admin.tenants')]);
    }
}
