<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Language: the user's own choice, else the company default, else Pashto. */
class SetLocale
{
    public const LOCALES = ['ps' => 'پښتو', 'fa' => 'دری', 'en' => 'English'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->user()?->locale
            ?: $request->session()->get('locale')
            ?: (tenancy()->initialized ? (Setting::get('locale') ?: tenant('locale')) : null)
            ?: 'ps';

        app()->setLocale(array_key_exists($locale, self::LOCALES) ? $locale : 'ps');

        return $next($request);
    }

    public static function isRtl(?string $locale = null): bool
    {
        return in_array($locale ?? app()->getLocale(), ['ps', 'fa'], true);
    }
}
