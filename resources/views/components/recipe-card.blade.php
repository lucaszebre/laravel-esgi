@props(['recipe'])

{{-- Expects $recipe with user + category loaded and reviews_avg_rating (withAvg). --}}
<article {{ $attributes->merge(['class' => 'relative overflow-hidden rounded-lg border border-stone-200 bg-white p-4 transition hover:border-stone-400']) }}>
    @if ($recipe->image_path)
        <img src="{{ $recipe->imageUrl() }}" alt="" class="-mx-4 -mt-4 mb-3 aspect-video w-[calc(100%+2rem)] max-w-none object-cover">
    @endif
    @auth
        @php
            $isFavorite = auth()->user()->favorites->contains('id', $recipe->id);
        @endphp

        <form method="POST" action="{{ route('recipes.favorite', $recipe) }}"
            class="absolute right-3 top-3 z-10">
            @csrf
            <button type="submit"
                    aria-label="{{ $isFavorite ? __('Remove from favorites') : __('Add to favorites') }}"
                    title="{{ $isFavorite ? __('Remove from favorites') : __('Add to favorites') }}"
                    class="rounded-full bg-white px-3 py-1 text-xl shadow hover:bg-stone-100">
                {{ $isFavorite ? '♥' : '♡' }}
            </button>
        </form>
    @endauth
    <p class="text-xs uppercase tracking-wide text-stone-500">{{ $recipe->category?->name ?? __('Uncategorized') }}</p>
    <h2 class="mt-1 font-semibold">
        <a href="{{ route('recipes.show', $recipe) }}" class="after:absolute after:inset-0">{{ $recipe->title }}</a>
    </h2>
    <p class="mt-2 line-clamp-2 text-sm text-stone-600">{{ $recipe->description }}</p>
    <p class="mt-3 text-xs text-stone-500">
        {{ $recipe->prep_minutes }} min · {{ $recipe->difficulty->label() }}
        @if ($recipe->reviews_avg_rating)
            · ★ {{ number_format($recipe->reviews_avg_rating, 1) }}
        @endif
        · {{ __('by') }}
        <a href="{{ route('users.show', $recipe->user) }}"
        class="relative z-10 underline hover:text-stone-900">
            {{ $recipe->user->name }}
        </a>
    </p>
</article>
