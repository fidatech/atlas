<?php

namespace App\Livewire\Tenant\Settings;

use App\Models\Setting;
use Livewire\Component;

class Company extends Component
{
    public string $company_name = '';

    public string $company_phone = '';

    public string $company_address = '';

    public string $locale = 'fa';

    public string $statement_footer = '';

    public function mount(): void
    {
        $this->company_name = (string) Setting::get('company_name', tenant('name'));
        $this->company_phone = (string) Setting::get('company_phone', '');
        $this->company_address = (string) Setting::get('company_address', '');
        $this->locale = (string) (Setting::get('locale') ?: tenant('locale') ?: 'fa');
        $this->statement_footer = (string) Setting::get('statement_footer', '');
    }

    public function save(): void
    {
        $data = $this->validate([
            'company_name' => 'required|string|max:150',
            'company_phone' => 'nullable|string|max:100',
            'company_address' => 'nullable|string|max:255',
            'locale' => 'required|in:ps,fa,en',
            'statement_footer' => 'nullable|string|max:500',
        ]);
        foreach ($data as $k => $v) {
            Setting::put($k, $v);
        }
        activity('settings')->withProperties($data)->log('company settings updated');
        $this->dispatch('toast', message: __('Saved.'));
    }

    public function render()
    {
        return view('livewire.tenant.settings.company')->title(__('Company'));
    }
}
