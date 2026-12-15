@props(['rating'])

@php($rounded = (int) round($rating))
<span {{ $attributes->merge(['class' => 'text-amber-500']) }} aria-label="{{ __(':rating out of 5', ['rating' => number_format($rating, 1)]) }}">
    {{ str_repeat('★', $rounded) }}<span class="text-stone-300">{{ str_repeat('★', 5 - $rounded) }}</span>
</span>
