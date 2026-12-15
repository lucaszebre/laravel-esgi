<nav class="mb-6 flex gap-4 border-b border-stone-200 text-sm">
    @foreach (['admin.categories.*' => ['admin.categories.index', __('Categories')], 'admin.trash.*' => ['admin.trash.index', __('Trash')]] as $pattern => [$route, $label])
        <a href="{{ route($route) }}" @class([
            '-mb-px border-b-2 px-1 pb-2',
            'border-stone-900 font-medium text-stone-900' => request()->routeIs($pattern),
            'border-transparent text-stone-600 hover:text-stone-900' => ! request()->routeIs($pattern),
        ])>{{ $label }}</a>
    @endforeach
</nav>
