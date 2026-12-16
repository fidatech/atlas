<?php

namespace App\Livewire\Tenant\Settings;

use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Activitylog\Models\Activity as Log;

/** Who did what: sign-ins, settings, users, rates, edits. */
class Activity extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $log = '';

    public function render()
    {
        return view('livewire.tenant.settings.activity', [
            'items' => Log::query()->with('causer')->when($this->log !== '', fn ($q) => $q->where('log_name', $this->log))->latest('id')->paginate(40),
            'logs' => Log::query()->distinct()->pluck('log_name'),
        ])->title(__('Activity log'))->layoutData(['back' => route('administration')]);
    }
}
