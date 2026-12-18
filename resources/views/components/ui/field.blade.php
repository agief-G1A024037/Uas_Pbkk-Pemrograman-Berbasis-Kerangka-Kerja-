@props(['label', 'name', 'hint' => null])
<div {{ $attributes->class('ws-field') }}>
    <label for="{{ $name }}">{{ $label }}</label>
    {{ $slot }}
    @if ($hint)<span class="ws-meta" id="{{ $name }}-hint">{{ $hint }}</span>@endif
    @error($name)<span class="ws-error" id="{{ $name }}-error"><x-icon name="circle-alert" />{{ $message }}</span>@enderror
</div>
