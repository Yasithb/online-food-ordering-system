@props(['path' => null, 'name' => '', 'hint' => ''])

@if ($path)
    <img src="{{ food_image($path) }}" alt="{{ $name }}" loading="lazy" {{ $attributes }}>
@else
    <div {{ $attributes->class('food-placeholder') }} role="img" aria-label="{{ $name }}">{{ food_emoji($hint.' '.$name) }}</div>
@endif
