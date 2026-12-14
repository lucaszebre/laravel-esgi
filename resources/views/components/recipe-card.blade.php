@props(['recipe'])

{{-- Expects $recipe with user + category loaded and reviews_avg_rating (withAvg). --}}
<article {{ $attributes->merge(['class' => 'relative overflow-hidden rounded-lg border border-stone-200 bg-white p-4 transition hover:border-stone-400']) }}>
    @if ($recipe->image_path)
        <img src="{{ $recipe->imageUrl() }}" alt="" class="-mx-4 -mt-4 mb-3 aspect-video w-[calc(100%+2rem)] max-w-none object-cover">
    @endif
    <p class="text-xs uppercase tracking-wide text-stone-500">{{ $recipe->category?->name ?? 'Uncategorized' }}</p>
    <h2 class="mt-1 font-semibold">
        <a href="{{ route('recipes.show', $recipe) }}" class="after:absolute after:inset-0">{{ $recipe->title }}</a>
    </h2>
    <p class="mt-2 line-clamp-2 text-sm text-stone-600">{{ $recipe->description }}</p>
    <p class="mt-3 text-xs text-stone-500">
        {{ $recipe->prep_minutes }} min · {{ $recipe->difficulty->label() }}
        @if ($recipe->reviews_avg_rating)
            · ★ {{ number_format($recipe->reviews_avg_rating, 1) }}
        @endif
        · by {{ $recipe->user->name }}
    </p>
</article>
