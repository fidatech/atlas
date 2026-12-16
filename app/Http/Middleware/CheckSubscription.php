<?php

namespace App\Http\Middleware;

use App\Models\Subscription;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks a client whose subscription has ended (they can still sign in and see the renewal page)
 * and shares the subscription with every view for the "ends soon" banner.
 */
class CheckSubscription
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenantId = tenant('id');
        $sub = Cache::remember("tenant:{$tenantId}:subscription", 300, fn () => tenancy()->central(
            fn () => Subscription::query()->where('tenant_id', $tenantId)->latest('id')->first()
        ));

        View::share('subscription', $sub);

        if ($sub && ! $sub->isUsable() && ! $request->routeIs('subscription.expired', 'logout', 'login')) {
            return redirect()->route('subscription.expired');
        }

        return $next($request);
    }
}
