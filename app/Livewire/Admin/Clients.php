<?php

namespace App\Livewire\Admin;

use App\Models\Tenant;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts::admin')]
class Clients extends Component
{
    #[Url(except: '')]
    public string $q = '';

    public function render()
    {
        $tenants = Tenant::query()->with('domains')
            ->with(['subscriptions' => fn ($q) => $q->latest('id')->with('plan')])
            ->when($this->q !== '', fn ($w) => $w->where(fn ($w) => $w->where('id', 'like', "%{$this->q}%")->orWhere('name', 'like', "%{$this->q}%")))
            ->orderBy('name')->get();

        return view('livewire.admin.clients', ['tenants' => $tenants])->title(__('Clients'));
    }
}
