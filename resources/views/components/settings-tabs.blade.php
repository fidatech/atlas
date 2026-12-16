{{-- Tabs across the settings pages (desktop has them in the sidebar too; on phones this is the way across). --}}
@php
$tabs = [
    ['settings.company', __('Company'), 'settings.manage'],
    ['settings.currencies', __('Currencies & rates'), 'rates.manage'],
    ['settings.grades', __('Grades'), 'grades.manage'],
    ['settings.users', __('Users'), 'users.manage'],
    ['settings.roles', __('Roles'), 'roles.manage'],
    ['settings.activity', __('Activity log'), 'users.manage'],
];
@endphp
<nav class="flex gap-1.5 overflow-x-auto -mx-4 px-4 lg:mx-0 lg:px-0 pb-1 mb-3 lg:hidden">
    @foreach ($tabs as [$r, $l, $p])
        @can($p)
            <a href="{{ route($r) }}" wire:navigate class="chip h-9 px-3.5 text-[13px] whitespace-nowrap {{ request()->routeIs($r) ? 'bg-brand text-white' : 'bg-white border border-line text-ink' }}">{{ $l }}</a>
        @endcan
    @endforeach
</nav>
