@props(['error' => false])
<div role="{{ $error ? 'alert' : 'status' }}" class="ws-message">
    <x-icon :name="$error ? 'circle-alert' : 'circle-check'" />
    <div>{{ $slot }}</div>
</div>
