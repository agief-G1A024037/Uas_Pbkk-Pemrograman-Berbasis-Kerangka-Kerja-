@props(['name', 'size' => 20])
<svg {{ $attributes->class('icon') }} width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24"
    aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
    <use href="{{ asset('icons.svg') }}#{{ $name }}"/>
</svg>
