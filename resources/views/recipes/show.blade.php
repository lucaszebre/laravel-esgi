<x-layout :title="$recipe->title">
    <div class="flex items-center justify-between">
        <a href="{{ route('recipes.index') }}" class="text-sm text-stone-600 hover:text-stone-900">← {{ __('All recipes') }}</a>

        <div class="flex items-center gap-3 text-sm">
            @can('update', $recipe)
                <a href="{{ route('recipes.edit', $recipe) }}" class="rounded-md border border-stone-300 bg-white px-3 py-1.5 hover:border-stone-500">{{ __('Edit') }}</a>
            @endcan
            @can('delete', $recipe)
                <form method="POST" action="{{ route('recipes.destroy', $recipe) }}" data-confirm="{{ __('Delete this recipe?') }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-md border border-red-200 bg-white px-3 py-1.5 text-red-700 hover:border-red-400">{{ __('Delete') }}</button>
                </form>
            @endcan
        </div>
    </div>

    @if ($recipe->image_path)
        <img src="{{ $recipe->imageUrl() }}" alt="{{ $recipe->title }}" class="mt-4 aspect-[3/1] w-full rounded-lg object-cover">
    @endif

    <header class="mt-4">
        <p class="text-xs uppercase tracking-wide text-stone-500">{{ $recipe->category?->name ?? __('Uncategorized') }}</p>
        <h1 class="mt-1 text-3xl font-semibold">{{ $recipe->title }}</h1>
        <p class="mt-2 max-w-2xl text-stone-600">{{ $recipe->description }}</p>

        <dl class="mt-4 flex flex-wrap gap-x-6 gap-y-2 text-sm">
            <div><dt class="inline text-stone-500">Time</dt> <dd class="inline font-medium">{{ $recipe->prep_minutes }} min</dd></div>
            <div><dt class="inline text-stone-500">Serves</dt> <dd class="inline font-medium">{{ $recipe->servings }}</dd></div>
            <div><dt class="inline text-stone-500">Difficulty</dt> <dd class="inline font-medium">{{ $recipe->difficulty->label() }}</dd></div>
            <div><dt class="inline text-stone-500">By</dt> <dd class="inline font-medium">{{ $recipe->user->name }}</dd></div>
            @if ($averageRating)
                <div><dt class="sr-only">{{ __('Rating') }}</dt> <dd class="inline"><x-stars :rating="$averageRating" /> <span class="text-stone-500">({{ $recipe->reviews->count() }})</span></dd></div>
            @endif
        </dl>
    </header>

    @auth
        <section class="mt-6 rounded-lg border border-stone-200 bg-white p-5">
            <h2 class="font-semibold">Add to your meal planner</h2>

            <form method="POST" action="{{ route('planner.store') }}" class="mt-3 flex flex-wrap items-end gap-3">
                @csrf

                <input type="hidden" name="recipe_id" value="{{ $recipe->id }}">

                <label class="text-sm text-stone-600">
                    Date
                    <input
                        type="date"
                        name="planned_for"
                        value="{{ now()->toDateString() }}"
                        required
                        class="mt-1 block rounded-md border-stone-300 text-sm"
                    >
                </label>

                <label class="text-sm text-stone-600">
                    Meal
                    <select name="meal_type" required class="mt-1 block rounded-md border-stone-300 text-sm">
                        <option value="breakfast">Breakfast</option>
                        <option value="lunch">Lunch</option>
                        <option value="dinner">Dinner</option>
                    </select>
                </label>

                <label class="text-sm text-stone-600">
                    Servings
                    <input
                        type="number"
                        name="servings"
                        min="1"
                        max="12"
                        value="{{ min(12, $recipe->servings) }}"
                        required
                        class="mt-1 block w-20 rounded-md border-stone-300 text-sm"
                    >
                </label>

                <button
                    type="submit"
                    class="rounded-md bg-stone-900 px-4 py-2 text-sm font-medium text-white hover:bg-stone-700"
                >
                    Add to planner
                </button>
            </form>
            @error('planned_for')
                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </section>
        @php
            $isFavorite = auth()->user()->favorites->contains('id', $recipe->id);
        @endphp

        <form method="POST" action="{{ route('recipes.favorite', $recipe) }}" class="mt-4">
            @csrf
            <button type="submit"
                    class="rounded-md border border-stone-300 px-4 py-2 text-sm hover:bg-stone-100">
                {{ $isFavorite ? '♥ Remove from favorites' : '♡ Add to favorites' }}
            </button>
        </form>
    @endauth

    <div class="mt-8 grid gap-8 md:grid-cols-3">
        <section class="rounded-lg border border-stone-200 bg-white p-5">
            <h2 class="font-semibold">{{ __('Ingredients') }}</h2>
            <ul class="mt-3 divide-y divide-stone-100 text-sm">
                @foreach ($recipe->ingredients as $ingredient)
                    <li class="flex justify-between gap-4 py-2">
                        <span>{{ $ingredient->name }}</span>
                        <span class="text-stone-500">{{ $ingredient->pivot->amount() }}</span>
                    </li>
                @endforeach
            </ul>
        </section>

        <section class="md:col-span-2">
            <h2 class="font-semibold">Instructions</h2>
            {{-- Issue #11 replaces this with a $recipe->steps accessor. --}}
            <ol class="mt-3 list-decimal space-y-2 pl-5 text-stone-700">
                @foreach (Str::of($recipe->instructions)->explode("\n")->map(fn ($line) => trim($line))->filter() as $step)
                    <li>{{ $step }}</li>
                @endforeach
            </ol>
        </section>
    </div>

    <section id="reviews" class="mt-10 scroll-mt-6">
        <h2 class="font-semibold">{{ __('Reviews') }}</h2>

        <div class="mt-3 grid gap-8 md:grid-cols-3">
            <div class="space-y-6 text-sm">
                @if ($recipe->reviews->isNotEmpty())
                    <div>
                        <p class="text-3xl font-semibold">{{ number_format($averageRating, 1) }}</p>
                        <x-stars :rating="$averageRating" />
                        <ul class="mt-3 space-y-1">
                            @foreach ($ratingBreakdown as $stars => $count)
                                <li class="flex items-center gap-2">
                                    <span class="w-6 text-stone-500">{{ $stars }}★</span>
                                    <span class="h-2 flex-1 rounded bg-stone-200">
                                        <span class="block h-2 rounded bg-amber-400" style="width: {{ $count / $recipe->reviews->count() * 100 }}%"></span>
                                    </span>
                                    <span class="w-4 text-right text-stone-500">{{ $count }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @guest
                    <p class="text-stone-600"><a href="{{ route('login') }}" class="underline">{{ __('Log in to leave a review.') }}</a></p>
                @else
                    @if ($userReview)
                        <p class="text-stone-600">{{ __('You rated this recipe :rating/5.', ['rating' => $userReview->rating]) }}</p>
                        @error('rating') <p class="text-red-600">{{ $message }}</p> @enderror
                    @elsecan('create', [App\Models\Review::class, $recipe])
                        <form method="POST" action="{{ route('recipes.reviews.store', $recipe) }}" class="rounded-lg border border-stone-200 bg-white p-4">
                            @csrf
                            <fieldset>
                                <legend class="font-medium text-stone-700">{{ __('Your rating') }}</legend>
                                <div class="mt-2 flex gap-3">
                                    @foreach (range(1, 5) as $stars)
                                        <label class="flex items-center gap-1">
                                            <input type="radio" name="rating" value="{{ $stars }}" @checked(old('rating') == $stars) required>
                                            {{ $stars }}★
                                        </label>
                                    @endforeach
                                </div>
                                @error('rating') <p class="mt-1 text-red-600">{{ $message }}</p> @enderror
                            </fieldset>

                            <label for="comment" class="mt-4 block font-medium text-stone-700">{{ __('Comment') }} <span class="font-normal text-stone-500">{{ __('(optional)') }}</span></label>
                            <textarea id="comment" name="comment" rows="3" maxlength="1000" class="mt-1 block w-full rounded-md border border-stone-300 px-3 py-2 focus:border-stone-500 focus:outline-none">{{ old('comment') }}</textarea>
                            @error('comment') <p class="mt-1 text-red-600">{{ $message }}</p> @enderror

                            <button type="submit" class="mt-3 rounded-md bg-stone-900 px-4 py-2 text-white hover:bg-stone-700">{{ __('Post review') }}</button>
                        </form>
                    @else
                        <p class="text-stone-600">{{ __('This is your recipe, so you can\'t review it.') }}</p>
                    @endif
                @endguest
            </div>

            <div class="md:col-span-2">
                @if ($recipe->reviews->isEmpty())
                    <p class="text-sm text-stone-600">{{ __('No reviews yet.') }}</p>
                @else
                    <ul class="space-y-4">
                        @foreach ($recipe->reviews as $review)
                            <li class="rounded-lg border border-stone-200 bg-white p-4 text-sm">
                                <div class="flex items-center justify-between gap-4">
                                    <span class="font-medium">{{ $review->user->name }}</span>
                                    <span class="flex items-center gap-3 text-xs text-stone-500">
                                        {{ $review->created_at->diffForHumans() }}
                                        @can('delete', $review)
                                            <form method="POST" action="{{ route('reviews.destroy', $review) }}" data-confirm="{{ __('Delete your review?') }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-red-700 underline">{{ __('Delete') }}</button>
                                            </form>
                                        @endcan
                                    </span>
                                </div>
                                <x-stars :rating="$review->rating" class="text-amber-500" />
                                @if ($review->comment)
                                    <p class="mt-1 text-stone-700">{{ $review->comment }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </section>

    @if ($related->isNotEmpty())
        <section class="mt-10">
            <h2 class="font-semibold">{{ __('More :category recipes', ['category' => $recipe->category->name]) }}</h2>
            <div class="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($related as $other)
                    <x-recipe-card :recipe="$other" />
                @endforeach
            </div>
        </section>
    @endif
</x-layout>
