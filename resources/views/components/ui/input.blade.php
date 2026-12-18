@props(['name', 'label', 'value' => '', 'type' => 'text', 'hint' => null])
@php($entered = old($name, $value))
<x-ui.field :name="$name" :label="$label" :hint="$hint">
    <input name="{{ $name }}" id="{{ $name }}" type="{{ $type }}" value="{{ is_scalar($entered) ? $entered : '' }}"
        @if ($errors->has($name)) aria-invalid="true" aria-describedby="{{ $name }}-error"
        @elseif ($hint) aria-describedby="{{ $name }}-hint" @endif
        {{ $attributes }}>
</x-ui.field>
