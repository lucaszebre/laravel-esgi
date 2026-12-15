@php($input = 'rounded-md border border-stone-300 px-2 py-1.5 text-sm focus:border-stone-500 focus:outline-none')
<div>
    <div class="flex gap-2">
        <input name="ingredients[{{ $i }}][name]" value="{{ $row['name'] ?? '' }}" list="ingredient-names" placeholder="{{ __('Ingredient') }}" aria-label="{{ __('Ingredient') }}" maxlength="60" class="{{ $input }} min-w-0 flex-1">
        <input name="ingredients[{{ $i }}][quantity]" value="{{ $row['quantity'] ?? '' }}" type="number" step="0.01" min="0.01" placeholder="{{ __('Qty') }}" aria-label="{{ __('Quantity') }}" class="{{ $input }} w-20">
        <select name="ingredients[{{ $i }}][unit]" aria-label="{{ __('Unit') }}" class="{{ $input }}">
            @foreach ($units as $unit)
                <option value="{{ $unit->value }}" @selected(($row['unit'] ?? 'g') === $unit->value)>{{ $unit->label() }}</option>
            @endforeach
        </select>
    </div>
    @foreach (['name', 'quantity', 'unit'] as $key)
        @error("ingredients.$i.$key") <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    @endforeach
</div>
