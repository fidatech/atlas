<?php

namespace App\Livewire\Admin;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\Tenant;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Throwable;

#[Layout('layouts::admin')]
class ClientShow extends Component
{
    public Tenant $tenant;

    public string $newDomain = '';

    public string $status = 'trial';

    public ?string $planId = null;

    public string $endsAt = '';

    public string $payAmount = '';

    public string $payMethod = '';

    public string $payNote = '';

    public string $payExtend = '12';

    public function mount(Tenant $tenant): void
    {
        $this->tenant = $tenant;
        $s = $this->subscription();
        $this->status = $s?->status ?? 'trial';
        $this->planId = $s?->plan_id ? (string) $s->plan_id : null;
        $this->endsAt = ($s?->status === 'trial' ? $s?->trial_ends_at : $s?->ends_at)?->format('Y-m-d') ?? now()->addMonth()->format('Y-m-d');
    }

    private function subscription(): ?Subscription
    {
        return $this->tenant->subscriptions()->latest('id')->first();
    }

    private function forget(): void
    {
        Cache::forget("tenant:{$this->tenant->id}:subscription");
    }

    public function addDomain(): void
    {
        $this->validate(['newDomain' => ['required', 'string', 'max:190', Rule::unique('domains', 'domain')]]);
        $this->tenant->domains()->create(['domain' => strtolower(trim($this->newDomain))]);
        $this->newDomain = '';
    }

    public function removeDomain(int $id): void
    {
        if ($this->tenant->domains()->count() > 1) {
            $this->tenant->domains()->whereKey($id)->delete();
        }
    }

    public function saveSubscription(): void
    {
        $this->validate(['status' => 'required|in:trial,active,expired,cancelled', 'planId' => 'nullable|exists:plans,id', 'endsAt' => 'required|date']);
        $s = $this->subscription() ?? new Subscription(['tenant_id' => $this->tenant->id, 'starts_at' => now()]);
        $s->fill(['status' => $this->status, 'plan_id' => $this->planId ?: null]);
        $end = Carbon::parse($this->endsAt)->endOfDay();
        $this->status === 'trial' ? $s->trial_ends_at = $end : $s->ends_at = $end;
        $s->save();
        $this->forget();
        $this->dispatch('toast', message: __('Saved.'));
    }

    /** Record a payment and extend the subscription by the chosen number of months. */
    public function recordPayment(): void
    {
        $this->validate(['payAmount' => 'required|numeric|min:0', 'payExtend' => 'required|integer|min:0|max:60']);
        $s = $this->subscription() ?? Subscription::query()->create(['tenant_id' => $this->tenant->id, 'status' => 'active', 'starts_at' => now()]);
        $plan = $s->plan;
        SubscriptionPayment::query()->create([
            'subscription_id' => $s->id, 'amount' => $this->payAmount, 'currency' => $plan?->currency ?? 'USD',
            'paid_at' => now(), 'method' => $this->payMethod ?: null, 'note' => $this->payNote ?: null, 'recorded_by' => auth()->id(),
        ]);
        $from = collect([$s->ends_at, $s->trial_ends_at, now()])->filter()->max();
        $s->forceFill(['status' => 'active', 'ends_at' => $from->copy()->addMonthsNoOverflow((int) $this->payExtend)->endOfDay()])->save();
        $this->endsAt = $s->ends_at->format('Y-m-d');
        $this->status = 'active';
        $this->reset('payAmount', 'payMethod', 'payNote');
        $this->forget();
        $this->dispatch('toast', message: __('Payment recorded.'));
    }

    public function render()
    {
        $stats = null;
        try {
            $stats = $this->tenant->run(fn () => [
                'users' => DB::table('users')->count(),
                'accounts' => DB::table('accounts')->where('is_system', false)->count(),
                'transactions' => DB::table('transactions')->count(),
                'last' => DB::table('transactions')->max('created_at'),
            ]);
        } catch (Throwable) {
            // database missing or not migrated
        }
        $s = $this->subscription();

        return view('livewire.admin.client-show', [
            'sub' => $s,
            'payments' => $s ? $s->payments()->latest('paid_at')->get() : collect(),
            'plans' => Plan::query()->get(),
            'imports' => $this->tenant->imports()->latest('id')->limit(10)->get(),
            'stats' => $stats,
        ])->title($this->tenant->name)->layoutData(['back' => route('admin.tenants')]);
    }
}
