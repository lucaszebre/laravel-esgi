<x-layout :title="$user->name">
    <header>
        <h1 class="text-3xl font-semibold">{{ $user->name }}</h1>
        <p class="mt-2 text-stone-500">{{ __('Public profile') }}</p>
    </header>

    <section class="mt-6 grid gap-4 sm:grid-cols-3">
        <div class="rounded-lg border border-stone-200 bg-white p-4">
            <p class="text-sm text-stone-500">{{ __('Recipes') }}</p>
            <p class="mt-1 text-2xl font-semibold">{{ $recipes->count() }}</p>
        </div>

        <div class="rounded-lg border border-stone-200 bg-white p-4">
            <p class="text-sm text-stone-500">{{ __('Favorites received') }}</p>
            <p class="mt-1 text-2xl font-semibold">{{ $favoritesReceived }}</p>
        </div>

        <div class="rounded-lg border border-stone-200 bg-white p-4">
            <p class="text-sm text-stone-500">{{ __('Average rating') }}</p>
            <p class="mt-1 text-2xl font-semibold">
                {{ $averageRating !== null ? number_format($averageRating, 1) . ' / 5' : '—' }}
            </p>
        </div>
    </section>

    <section class="mt-10">
        <h2 class="text-xl font-semibold">
            {{ __('Recipes by :name', ['name' => $user->name]) }}
        </h2>

        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($recipes as $recipe)
                <x-recipe-card :recipe="$recipe" />
            @empty
                <p class="text-stone-600">
                    {{ __("This user hasn't published any recipes yet.") }}
                </p>
            @endforelse
        </div>
    </section>
</x-layout>