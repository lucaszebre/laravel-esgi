<x-layout :title="__('Weekly meal planner')">
    @if ($errors->any())
        <div class="mt-4 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <p class="font-medium">{{ __('Please correct the following errors:') }}</p>

            <ul class="mt-2 list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold">{{ __('Weekly meal planner') }}</h1>
            <p class="mt-1 text-sm text-stone-600">
                {{ $weekStart->format('d/m/Y') }} – {{ $weekEnd->format('d/m/Y') }}
            </p>
        </div>

        <div class="flex gap-2">
            <a
                href="{{ route('planner.index', ['week' => $weekStart->subWeek()->toDateString()]) }}"
                class="rounded-md border border-stone-300 bg-white px-3 py-2 text-sm hover:bg-stone-100"
            >
                {{ __('← Previous week') }}
            </a>

            <a
                href="{{ route('planner.index') }}"
                class="rounded-md border border-stone-300 bg-white px-3 py-2 text-sm hover:bg-stone-100"
            >
                {{ __('This week') }}
            </a>

            <a
                href="{{ route('planner.index', ['week' => $weekStart->addWeek()->toDateString()]) }}"
                class="rounded-md border border-stone-300 bg-white px-3 py-2 text-sm hover:bg-stone-100"
            >
                {{ __('Next week →') }}
            </a>
        </div>
    </div>

    @if ($isPastWeek)
        <p class="mt-4 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
            {{ __('This is a past week. Your planner is in read-only mode.') }}
        </p>
    @endif

    @if ($recipes->isEmpty())
        <p class="mt-8 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
            {{ __('No recipes are available yet. Add a recipe before planning your meals.') }}
        </p>
    @endif

    <div class="mt-8 grid gap-5 md:grid-cols-2">
        @foreach ($days as $day)
            @php
                $dayKey = $day->toDateString();
                $dayPlans = $plansByDay->get($dayKey, collect());
            @endphp

            <section class="rounded-lg border border-stone-200 bg-white p-4">
                <h2 class="mb-4 text-lg font-semibold">
                    {{ ucfirst($day->translatedFormat('l d/m')) }}
                </h2>

                <div class="space-y-5">
                    @foreach ($mealTypes as $mealType)
                        @php
                            $plan = $dayPlans->get($mealType->value);
                        @endphp

                        <div class="border-t border-stone-100 pt-4">
                            <h3 class="font-medium text-stone-700">
                                {{ $mealType->label() }}
                            </h3>

                            @if ($plan)
                                <div class="mt-2 rounded-md bg-emerald-50 p-3">
                                    <p class="font-medium text-emerald-900">
                                        {{ $plan->recipe?->title ?? __('Deleted recipe') }}
                                    </p>

                                    <p class="mt-1 text-sm text-emerald-800">
                                        {{ __(':count serving(s)', ['count' => $plan->servings]) }}
                                    </p>

                                    @if (!$isPastWeek)
                                        <form
                                            method="POST"
                                            action="{{ route('planner.destroy', $plan) }}"
                                            class="mt-3"
                                            data-confirm="{{ __('Remove this meal from your planner?') }}"
                                        >
                                            @csrf
                                            @method('DELETE')

                                            <button
                                                type="submit"
                                                class="text-sm font-medium text-red-700 hover:text-red-900"
                                            >
                                                {{ __('Remove meal') }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            @else
                                <p class="mt-2 text-sm text-stone-500">
                                    {{ __('No meal planned.') }}
                                </p>
                            @endif

                            @if ($recipes->isNotEmpty() && !$isPastWeek)
                                <form
                                    method="POST"
                                    action="{{ route('planner.store') }}"
                                    class="mt-3 space-y-2"
                                >
                                    @csrf

                                    <input
                                        type="hidden"
                                        name="planned_for"
                                        value="{{ $dayKey }}"
                                    >

                                    <input
                                        type="hidden"
                                        name="meal_type"
                                        value="{{ $mealType->value }}"
                                    >

                                    <label class="block text-sm text-stone-600">
                                        {{ $plan ? __('Replace with') : __('Add a recipe') }}

                                        <select
                                            name="recipe_id"
                                            required
                                            class="mt-1 w-full rounded-md border-stone-300 text-sm"
                                        >
                                            <option value="">{{ __('Choose a recipe') }}</option>

                                            @foreach ($recipes as $recipe)
                                                <option
                                                    value="{{ $recipe->id }}"
                                                    @selected($plan && $plan->recipe_id === $recipe->id)
                                                >
                                                    {{ $recipe->title }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </label>

                                    <label class="block text-sm text-stone-600">
                                        {{ __('Servings') }}

                                        <input
                                            type="number"
                                            name="servings"
                                            min="1"
                                            max="12"
                                            value="{{ $plan?->servings ?? 2 }}"
                                            required
                                            class="mt-1 w-24 rounded-md border-stone-300 text-sm"
                                        >
                                    </label>

                                    <button
                                        type="submit"
                                        class="rounded-md bg-stone-900 px-3 py-2 text-sm font-medium text-white hover:bg-stone-700"
                                    >
                                        {{ $plan ? __('Replace meal') : __('Add meal') }}
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
</x-layout>