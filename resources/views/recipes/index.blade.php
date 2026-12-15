<x-layout :title="__('Recipes')">
    <h1 class="text-2xl font-semibold">{{ __('Recipes') }}</h1>

    <form method="GET" action="{{ route('recipes.index') }}" class="mt-6 flex flex-wrap items-end gap-3 rounded-lg border border-stone-200 bg-white p-4">
        <div class="min-w-48 flex-1">
            <label for="search" class="block text-sm font-medium text-stone-700">{{ __('Search') }}</label>
            <input id="search" name="search" type="search" maxlength="100" value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('e.g. curry') }}"
                   class="mt-1 block w-full rounded-md border border-stone-300 px-3 py-2 focus:border-stone-500 focus:outline-none">
        </div>

        <div>
            <label for="category" class="block text-sm font-medium text-stone-700">{{ __('Category') }}</label>
            <select id="category" name="category" class="mt-1 block rounded-md border border-stone-300 px-3 py-2 focus:border-stone-500 focus:outline-none">
                <option value="">{{ __('All') }}</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(($filters['category'] ?? null) == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>

        <label class="flex items-center gap-2 py-2 text-sm text-stone-700">
            <input type="checkbox" name="quick" value="1" @checked($filters['quick'] ?? false)> {{ __('Ready in 30 min or less') }}
        </label>

        <button type="submit" class="rounded-md bg-stone-900 px-4 py-2 text-white hover:bg-stone-700">{{ __('Filter') }}</button>
        @if ($filters)
            <a href="{{ route('recipes.index') }}" class="py-2 text-sm text-stone-600 underline">{{ __('Reset') }}</a>
        @endif
    </form>

    {{-- a bad filter (unknown category, too-long search) redirects back here with an error --}}
    @if ($errors->hasAny(['search', 'category', 'quick']))
        <p class="mt-2 text-sm text-red-600">{{ $errors->first('search') ?: $errors->first('category') ?: $errors->first('quick') }}</p>
    @endif

    <p class="mt-6 text-sm text-stone-500">{{ trans_choice(':count recipe|:count recipes', $recipes->total()) }}</p>

    <div class="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($recipes as $recipe)
            <x-recipe-card :recipe="$recipe" />
        @empty
            <p class="text-stone-600">{{ __('No recipe matches these filters.') }}</p>
        @endforelse
    </div>

    <div class="mt-8">
        {{ $recipes->links() }}
    </div>
</x-layout>
