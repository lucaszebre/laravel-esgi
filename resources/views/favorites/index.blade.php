<x-layout :title="__('My favorites')">
    <h1 class="text-2xl font-semibold">{{ __('My favorites') }}</h1>

    <p class="mt-2 text-sm text-stone-500">
        {{ trans_choice(':count favorite recipe|:count favorite recipes', $favorites->total()) }}
    </p>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($favorites as $recipe)
            <x-recipe-card :recipe="$recipe" />
        @empty
            <p class="text-stone-600">
                {{ __('You haven\'t saved any recipes yet.') }}
                <a href="{{ route('recipes.index') }}" class="underline">
                    {{ __('Browse recipes') }}
                </a>
            </p>
        @endforelse
    </div>

    <div class="mt-8">
        {{ $favorites->links() }}
    </div>
</x-layout>
