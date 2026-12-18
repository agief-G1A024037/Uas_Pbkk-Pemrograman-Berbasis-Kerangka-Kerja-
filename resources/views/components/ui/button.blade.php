@props(['href' => null, 'icon' => null, 'primary' => false, 'type' => 'submit'])
@php($styles = ['ws-btn', 'ws-primary' => $primary])
@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($styles) }}>
        @if ($icon)<x-icon :name="$icon" />@endif{{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->class($styles) }}>
        @if ($icon)<x-icon :name="$icon" />@endif{{ $slot }}
    </button>
@endif
