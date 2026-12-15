<x-layout :title="__('Shopping list')">
    <div class="flex flex-wrap items-center justify-between gap-4 print:hidden">
        <div>
            <h1 class="text-2xl font-semibold">{{ __('Shopping list') }}</h1>
            <p class="mt-1 text-sm text-stone-600">
                {{ $weekStart->format('d/m/Y') }} – {{ $weekEnd->format('d/m/Y') }}
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a
                href="{{ route('shopping-list.index', ['week' => $weekStart->subWeek()->toDateString()]) }}"
                class="rounded-md border border-stone-300 bg-white px-3 py-2 text-sm hover:bg-stone-100"
            >
<<<<<<< HEAD
                ← {{ __('Previous week') }}
=======
                {{ __('← Previous week') }}
>>>>>>> 65c9c66872f2de09413a4b79f74fb0fa76055e90
            </a>

            <a
                href="{{ route('shopping-list.index') }}"
                class="rounded-md border border-stone-300 bg-white px-3 py-2 text-sm hover:bg-stone-100"
            >
                {{ __('This week') }}
            </a>

            <a
                href="{{ route('shopping-list.index', ['week' => $weekStart->addWeek()->toDateString()]) }}"
                class="rounded-md border border-stone-300 bg-white px-3 py-2 text-sm hover:bg-stone-100"
            >
<<<<<<< HEAD
                {{ __('Next week') }} →
=======
                {{ __('Next week →') }}
>>>>>>> 65c9c66872f2de09413a4b79f74fb0fa76055e90
            </a>

            <button
                type="button"
                onclick="window.print()"
                class="rounded-md bg-stone-900 px-3 py-2 text-sm text-white hover:bg-stone-700"
            >
                {{ __('Print') }}
            </button>
        </div>
    </div>

    @if ($items->isEmpty())
        <div class="mt-8 rounded-lg border border-stone-200 bg-white p-6 text-center">
            <h2 class="font-semibold">{{ __('Your shopping list is empty') }}</h2>
<<<<<<< HEAD

=======
>>>>>>> 65c9c66872f2de09413a4b79f74fb0fa76055e90
            <p class="mt-2 text-sm text-stone-600">
                {{ __('Add some meals to your planner to generate a shopping list.') }}
            </p>

            <a
                href="{{ route('planner.index', ['week' => $weekStart->toDateString()]) }}"
                class="mt-4 inline-block rounded-md bg-stone-900 px-4 py-2 text-sm text-white hover:bg-stone-700"
            >
                {{ __('Open meal planner') }}
            </a>
        </div>
    @else
        <div class="mt-8 space-y-3">
            <p class="text-sm text-stone-600 print:hidden">
                {{ __(':count ingredient(s) to buy. Tick each item as you shop.', ['count' => $items->count()]) }}
            </p>

            @foreach ($items as $item)
                <label class="flex cursor-pointer gap-3 rounded-lg border border-stone-200 bg-white p-4 print:break-inside-avoid">
                    <input
                        type="checkbox"
                        class="mt-1 h-4 w-4 rounded border-stone-300 text-stone-900 focus:ring-stone-500 print:hidden"
                    >

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <span class="font-medium">
                                {{ $item['ingredient']->name }}
                            </span>

                            <span class="text-sm font-semibold text-stone-700">
                                {{ rtrim(rtrim(number_format($item['quantity'], 2, '.', ''), '0'), '.') }}
                                {{ $item['unit'] === App\Enums\Unit::Piece ? '' : $item['unit']->label() }}
                            </span>
                        </div>

                        <p class="mt-1 text-xs text-stone-500">
                            {{ __('Used in:') }}
                            {{ $item['recipes']->implode(', ') }}
                        </p>
                    </div>
                </label>
            @endforeach
        </div>
    @endif
</x-layout>