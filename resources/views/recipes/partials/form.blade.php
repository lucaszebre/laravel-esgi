{{-- Shared by create.blade.php and edit.blade.php. --}}
@php
    $field = 'mt-1 block w-full rounded-md border border-stone-300 px-3 py-2 focus:border-stone-500 focus:outline-none';

    // Ingredient rows: what was just submitted (after a validation error), or the recipe's current ingredients,
    // followed by 3 empty rows. Empty rows are ignored by StoreRecipeRequest::prepareForValidation().
    // Row keys are kept as submitted, so validation errors ("ingredients.4.name") land on the right row.
    $rows = collect(old('ingredients', $recipe->ingredients->map(fn ($ingredient) => [
        'name' => $ingredient->name,
        'quantity' => $ingredient->pivot->quantity,
        'unit' => $ingredient->pivot->unit->value,
    ])->all()))->filter(fn ($row) => is_array($row) && (filled($row['name'] ?? null) || filled($row['quantity'] ?? null)));

    $nextIndex = $rows->isEmpty() ? 0 : $rows->keys()->max() + 1;
    foreach (range(1, 3) as $blank) {
        $rows->put($nextIndex++, ['name' => '', 'quantity' => '', 'unit' => 'g']);
    }
@endphp

<div class="grid gap-6 md:grid-cols-2">
    <div class="space-y-4">
        <x-input name="title" :label="__('Title')" :value="$recipe->title" required maxlength="120" />

        <div>
            <label for="description" class="block text-sm font-medium text-stone-700">{{ __('Short description') }}</label>
            <textarea id="description" name="description" rows="2" required maxlength="500" class="{{ $field }}">{{ old('description', $recipe->description) }}</textarea>
            @error('description') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="grid grid-cols-2 gap-4">
            <x-input name="servings" :label="__('Servings')" type="number" min="1" max="20" :value="$recipe->servings ?? 2" required />
            <x-input name="prep_minutes" :label="__('Time (minutes)')" type="number" min="1" max="1440" :value="$recipe->prep_minutes" required />
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label for="difficulty" class="block text-sm font-medium text-stone-700">{{ __('Difficulty') }}</label>
                <select id="difficulty" name="difficulty" class="{{ $field }}">
                    @foreach ($difficulties as $difficulty)
                        <option value="{{ $difficulty->value }}" @selected(old('difficulty', $recipe->difficulty?->value) === $difficulty->value)>{{ $difficulty->label() }}</option>
                    @endforeach
                </select>
                @error('difficulty') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="category_id" class="block text-sm font-medium text-stone-700">{{ __('Category') }}</label>
                <select id="category_id" name="category_id" class="{{ $field }}">
                    <option value="">{{ __('None') }}</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(old('category_id', $recipe->category_id) == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
                @error('category_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <label for="image" class="block text-sm font-medium text-stone-700">{{ __('Photo') }} <span class="font-normal text-stone-500">{{ __('(jpg, png or webp, 2 MB max)') }}</span></label>
            @if ($recipe->image_path)
                <img src="{{ $recipe->imageUrl() }}" alt="" class="mt-2 h-24 w-36 rounded-md object-cover">
                <label class="mt-2 flex items-center gap-2 text-sm text-stone-700">
                    <input type="checkbox" name="remove_image" value="1"> {{ __('Remove the current photo') }}
                </label>
            @endif
            <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" class="mt-2 block w-full text-sm">
            @error('image') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
    </div>

    <div class="space-y-4">
        <div>
            <label for="instructions" class="block text-sm font-medium text-stone-700">{{ __('Instructions') }} <span class="font-normal text-stone-500">{{ __('(one step per line)') }}</span></label>
            <textarea id="instructions" name="instructions" rows="8" required maxlength="5000" class="{{ $field }}">{{ old('instructions', $recipe->instructions) }}</textarea>
            @error('instructions') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <fieldset>
            <legend class="text-sm font-medium text-stone-700">{{ __('Ingredients') }}</legend>
            @error('ingredients') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror

            <datalist id="ingredient-names">
                @foreach ($ingredientNames as $name)
                    <option value="{{ $name }}">
                @endforeach
            </datalist>

            <div data-rows data-next-index="{{ $nextIndex }}" class="mt-2 space-y-2">
                @foreach ($rows as $i => $row)
                    @include('recipes.partials.ingredient-row', ['i' => $i, 'row' => $row])
                @endforeach
            </div>

            <template data-row-template>
                @include('recipes.partials.ingredient-row', ['i' => '__INDEX__', 'row' => ['name' => '', 'quantity' => '', 'unit' => 'g']])
            </template>

            <button type="button" data-add-row class="mt-2 text-sm text-stone-600 underline hover:text-stone-900">+ {{ __('Add an ingredient') }}</button>
        </fieldset>
    </div>
</div>
