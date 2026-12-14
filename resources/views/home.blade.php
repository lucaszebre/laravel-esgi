<x-layout>
    <h1 class="text-2xl font-semibold">Latest recipes</h1>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($recipes as $recipe)
            <article class="rounded-lg border border-stone-200 bg-white p-4">
                <p class="text-xs uppercase tracking-wide text-stone-500">{{ $recipe->category?->name ?? 'Uncategorized' }}</p>
                <h2 class="mt-1 font-semibold">{{ $recipe->title }}</h2>
                <p class="mt-2 line-clamp-2 text-sm text-stone-600">{{ $recipe->description }}</p>
                <p class="mt-3 text-xs text-stone-500">
                    {{ $recipe->prep_minutes }} min · {{ $recipe->difficulty->label() }}
                    @if ($recipe->reviews_avg_rating)
                        · ★ {{ number_format($recipe->reviews_avg_rating, 1) }}
                    @endif
                    · by {{ $recipe->user->name }}
                </p>
            </article>
        @empty
            <p class="text-stone-600">No recipes yet. Run <code>php artisan migrate --seed</code> to load the demo data.</p>
        @endforelse
    </div>
</x-layout>
