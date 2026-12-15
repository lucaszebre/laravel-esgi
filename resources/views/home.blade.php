<x-layout>
    <div class="flex items-baseline justify-between">
        <h1 class="text-2xl font-semibold">{{ __('Latest recipes') }}</h1>
        <a href="{{ route('recipes.index') }}" class="text-sm text-stone-600 underline hover:text-stone-900">{{ __('All recipes →') }}</a>
    </div>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($recipes as $recipe)
            <x-recipe-card :recipe="$recipe" />
        @empty
            <p class="text-stone-600">{!! __('No recipes yet. Run :command to load the demo data.', ['command' => '<code>php artisan migrate --seed</code>']) !!}</p>
        @endforelse
    </div>
</x-layout>
