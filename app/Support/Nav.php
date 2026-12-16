<?php

namespace App\Support;

/**
 * Menus of the client app: the (short) sidebar, the quick-action bar, and the two hub pages that hold the rest
 * (Reports and Administration). One place, so the sidebar, the phone "More" page and the breadcrumbs agree.
 */
class Nav
{
    /** Sidebar items. @return list<array{route:string,icon:string,label:string,can:?string,match?:string}> */
    public static function main(): array
    {
        return [
            ['route' => 'dashboard', 'icon' => 'home', 'label' => __('Home'), 'can' => null],
            ['route' => 'accounts.index', 'icon' => 'users', 'label' => __('Accounts'), 'can' => 'accounts.view', 'match' => 'accounts.*'],
            ['route' => 'journal', 'icon' => 'journal', 'label' => __('Journal'), 'can' => 'accounts.view', 'match' => 'journal|entries.*'],
            ['route' => 'exchanges.index', 'icon' => 'exchange', 'label' => __('Exchange'), 'can' => 'exchanges.view', 'match' => 'exchanges.*'],
            ['route' => 'hawalas.index', 'icon' => 'send', 'label' => __('Hawala'), 'can' => 'hawalas.view', 'match' => 'hawalas.*'],
            ['route' => 'expenses.index', 'icon' => 'receipt', 'label' => __('Expenses'), 'can' => 'expenses.view', 'match' => 'expenses.*'],
            ['route' => 'reports', 'icon' => 'chart', 'label' => __('Reports'), 'can' => 'reports.view', 'match' => 'reports|reports.*'],
            ['route' => 'administration', 'icon' => 'gear', 'label' => __('Administration'), 'can' => 'administration', 'match' => 'administration|settings.*'],
        ];
    }

    /** Daily-work buttons under the top bar. @return list<array{url:string,icon:string,tone:string,label:string,can:string}> */
    public static function quick(): array
    {
        return [
            ['url' => route('entries.create', ['side' => 'credit']), 'icon' => 'up', 'tone' => 'credit', 'label' => __('Credit'), 'can' => 'transactions.create'],
            ['url' => route('entries.create', ['side' => 'debit']), 'icon' => 'down', 'tone' => 'debit', 'label' => __('Debit'), 'can' => 'transactions.create'],
            ['url' => route('entries.create', ['mode' => 'transfer']), 'icon' => 'transfer', 'tone' => 'brand', 'label' => __('Transfer'), 'can' => 'transactions.create'],
            ['url' => route('exchanges.create'), 'icon' => 'exchange', 'tone' => 'accent', 'label' => __('Exchange'), 'can' => 'exchanges.create'],
            ['url' => route('hawalas.create'), 'icon' => 'send', 'tone' => 'brand', 'label' => __('Hawala'), 'can' => 'hawalas.create'],
            ['url' => route('expenses.index', ['new' => 1]), 'icon' => 'receipt', 'tone' => 'muted', 'label' => __('Expense'), 'can' => 'expenses.create'],
            ['url' => route('accounts.create'), 'icon' => 'plus', 'tone' => 'brand', 'label' => __('New account'), 'can' => 'accounts.create'],
        ];
    }

    /** Cards of the Reports page. @return list<array{group:string, items:list<array>}> */
    public static function reports(): array
    {
        return [
            ['group' => __('Money and balances'), 'items' => [
                ['route' => 'reports.cash', 'icon' => 'cash', 'tone' => 'brand', 'label' => __('Cash'), 'text' => __('Cash in the till per currency, its value in dollars, and the money in and out of any day.'), 'can' => 'reports.view', 'figure' => 'cash'],
                ['route' => 'reports.debtors', 'icon' => 'down', 'tone' => 'debit', 'label' => __('Debtors'), 'text' => __('Everyone who owes you, per currency, with a WhatsApp reminder.'), 'can' => 'reports.view', 'figure' => 'debtors'],
                ['route' => 'reports.creditors', 'icon' => 'up', 'tone' => 'credit', 'label' => __('Creditors'), 'text' => __('Everyone you owe, per currency.'), 'can' => 'reports.view', 'figure' => 'creditors'],
                ['route' => 'accounts.index', 'icon' => 'users', 'tone' => 'brand', 'label' => __('Account statements'), 'text' => __('Open any customer, saraf or bank and see every line with its running balance.'), 'can' => 'accounts.view', 'figure' => 'accounts'],
            ]],
            ['group' => __('Business'), 'items' => [
                ['route' => 'reports.profit', 'icon' => 'trend', 'tone' => 'credit', 'label' => __('Profit & loss'), 'text' => __('Exchange profit and hawala commissions, less expenses, for any period, in dollars.'), 'can' => 'reports.profit', 'figure' => 'profit'],
                ['route' => 'exchanges.index', 'icon' => 'exchange', 'tone' => 'accent', 'label' => __('Exchanges'), 'text' => __('Every exchange by day, with its rate and profit.'), 'can' => 'exchanges.view', 'figure' => 'exchanges'],
                ['route' => 'hawalas.index', 'icon' => 'send', 'tone' => 'accent', 'label' => __('Hawalas'), 'text' => __('Sent and received hawalas, and the ones waiting to be paid.'), 'can' => 'hawalas.view', 'figure' => 'hawalas', 'params' => ['tab' => 'all']],
                ['route' => 'expenses.index', 'icon' => 'receipt', 'tone' => 'debit', 'label' => __('Expenses'), 'text' => __('Expenses of the month by type.'), 'can' => 'expenses.view', 'figure' => 'expenses'],
            ]],
            ['group' => __('Activity'), 'items' => [
                ['route' => 'journal', 'icon' => 'journal', 'tone' => 'brand', 'label' => __('Journal'), 'text' => __('Every transaction, filtered by type, user or date; deleted ones too.'), 'can' => 'accounts.view', 'figure' => 'today'],
                ['route' => 'settings.activity', 'icon' => 'clock', 'tone' => 'muted', 'label' => __('Activity log'), 'text' => __('Who signed in and who changed settings, rates or users.'), 'can' => 'users.manage', 'figure' => null],
            ]],
        ];
    }

    /** Cards of the Administration page, in groups. @return list<array{group:string, items:list<array>}> */
    public static function administration(): array
    {
        return [
            ['group' => __('Company'), 'items' => [
                ['route' => 'settings.company', 'icon' => 'building', 'tone' => 'brand', 'label' => __('Company'), 'text' => __('Name, logo, phone numbers, email, address and the language of the system.'), 'can' => 'settings.manage', 'figure' => null],
                ['route' => 'settings.currencies', 'icon' => 'globe', 'tone' => 'accent', 'label' => __('Currencies & rates'), 'text' => __('The currencies you work with and today\'s rates against the dollar.'), 'can' => 'rates.manage', 'figure' => 'currencies'],
                ['route' => 'settings.grades', 'icon' => 'filter', 'tone' => 'muted', 'label' => __('Account grades'), 'text' => __('Groups for your accounts, used in lists and reports.'), 'can' => 'grades.manage', 'figure' => 'grades'],
            ]],
            ['group' => __('People and security'), 'items' => [
                ['route' => 'settings.users', 'icon' => 'users', 'tone' => 'brand', 'label' => __('Users'), 'text' => __('Who can sign in, their role, and new passwords.'), 'can' => 'users.manage', 'figure' => 'users'],
                ['route' => 'settings.roles', 'icon' => 'lock', 'tone' => 'debit', 'label' => __('Roles & permissions'), 'text' => __('What each role may see and do.'), 'can' => 'roles.manage', 'figure' => 'roles'],
                ['route' => 'settings.activity', 'icon' => 'clock', 'tone' => 'muted', 'label' => __('Activity log'), 'text' => __('Sign-ins and every change to settings, users and rates.'), 'can' => 'users.manage', 'figure' => null],
            ]],
            ['group' => __('You'), 'items' => [
                ['route' => 'profile', 'icon' => 'bell', 'tone' => 'accent', 'label' => __('My profile'), 'text' => __('Your name, password, language and the notifications you receive.'), 'can' => null, 'figure' => null],
                ['route' => 'support', 'icon' => 'mail', 'tone' => 'credit', 'label' => __('Support'), 'text' => __('Ask Fida for help and read the answers; WhatsApp support.'), 'can' => null, 'figure' => null],
            ]],
        ];
    }

    public static function allowed(array $item): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }
        if (($item['can'] ?? null) === 'administration') {
            return self::canAdminister();
        }

        return empty($item['can']) || $user->can($item['can']);
    }

    public static function canAdminister(): bool
    {
        $user = auth()->user();

        return (bool) $user && collect(['settings.manage', 'users.manage', 'roles.manage', 'rates.manage', 'currencies.manage', 'grades.manage'])
            ->contains(fn ($p) => $user->can($p));
    }

    public static function active(array $item): bool
    {
        return request()->routeIs(...explode('|', $item['match'] ?? $item['route']));
    }

    /** Breadcrumbs above the page title: Home › (Reports | Administration) › page. @return list<array{0:string,1:?string}> */
    public static function crumbs(?string $title): array
    {
        $crumbs = [[__('Home'), route('dashboard')]];
        if (request()->routeIs('reports.*')) {
            $crumbs[] = [__('Reports'), route('reports')];
        } elseif (request()->routeIs('settings.*', 'profile', 'support')) {
            $crumbs[] = [__('Administration'), route('administration')];
        } elseif (request()->routeIs('accounts.show', 'accounts.edit', 'accounts.create')) {
            $crumbs[] = [__('Accounts'), route('accounts.index')];
        } elseif (request()->routeIs('exchanges.create')) {
            $crumbs[] = [__('Exchange'), route('exchanges.index')];
        } elseif (request()->routeIs('hawalas.create')) {
            $crumbs[] = [__('Hawala'), route('hawalas.index')];
        }
        if (! request()->routeIs('dashboard')) {
            $crumbs[] = [$title, null];
        }

        return $crumbs;
    }

    /** Icon of the current page, for the page header. */
    public static function icon(): string
    {
        foreach ([...self::main(), ...array_merge(...array_column(self::reports(), 'items')), ...array_merge(...array_column(self::administration(), 'items'))] as $item) {
            if (request()->routeIs($item['route'])) {
                return $item['icon'];
            }
        }

        return match (true) {
            request()->routeIs('entries.*') => 'journal',
            request()->routeIs('accounts.*') => 'users',
            request()->routeIs('exchanges.*') => 'exchange',
            request()->routeIs('hawalas.*') => 'send',
            request()->routeIs('notifications') => 'bell',
            default => 'home',
        };
    }
}
