<?php

namespace App\Support;

/** One list of menu items for the desktop sidebar, the phone tab bar and the "More" page. */
class Nav
{
    /** @return list<array{section:string, items:list<array{route:string,icon:string,label:string,can:?string,match?:string}>}> */
    public static function sections(): array
    {
        return [
            ['section' => __('Daily work'), 'items' => [
                ['route' => 'dashboard', 'icon' => 'home', 'label' => __('Home'), 'can' => null],
                ['route' => 'accounts.index', 'icon' => 'users', 'label' => __('Accounts'), 'can' => 'accounts.view', 'match' => 'accounts.*'],
                ['route' => 'journal', 'icon' => 'journal', 'label' => __('Journal'), 'can' => 'accounts.view', 'match' => 'journal'],
                ['route' => 'exchanges.index', 'icon' => 'exchange', 'label' => __('Exchange'), 'can' => 'exchanges.view', 'match' => 'exchanges.*'],
                ['route' => 'hawalas.index', 'icon' => 'send', 'label' => __('Hawala'), 'can' => 'hawalas.view', 'match' => 'hawalas.*'],
                ['route' => 'expenses.index', 'icon' => 'receipt', 'label' => __('Expenses'), 'can' => 'expenses.view', 'match' => 'expenses.*'],
            ]],
            ['section' => __('Reports'), 'items' => [
                ['route' => 'reports.cash', 'icon' => 'cash', 'label' => __('Cash'), 'can' => 'reports.view'],
                ['route' => 'reports.balances', 'icon' => 'chart', 'label' => __('Debtors & creditors'), 'can' => 'reports.view'],
                ['route' => 'reports.profit', 'icon' => 'trend', 'label' => __('Profit & loss'), 'can' => 'reports.profit'],
            ]],
            ['section' => __('Management'), 'items' => [
                ['route' => 'settings.company', 'icon' => 'building', 'label' => __('Company'), 'can' => 'settings.manage'],
                ['route' => 'settings.currencies', 'icon' => 'globe', 'label' => __('Currencies & rates'), 'can' => 'rates.manage'],
                ['route' => 'settings.grades', 'icon' => 'filter', 'label' => __('Account grades'), 'can' => 'grades.manage'],
                ['route' => 'settings.users', 'icon' => 'users', 'label' => __('Users'), 'can' => 'users.manage'],
                ['route' => 'settings.roles', 'icon' => 'lock', 'label' => __('Roles & permissions'), 'can' => 'roles.manage'],
                ['route' => 'settings.activity', 'icon' => 'clock', 'label' => __('Activity log'), 'can' => 'users.manage'],
            ]],
        ];
    }

    public static function allowed(array $item): bool
    {
        return ! $item['can'] || (auth()->user()?->can($item['can']) ?? false);
    }

    public static function active(array $item): bool
    {
        return request()->routeIs($item['match'] ?? $item['route']);
    }
}
