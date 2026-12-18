@props(['columns', 'label'])
<table {{ $attributes->class('ws-table') }} aria-label="{{ $label }}">
    <thead><tr>@foreach ($columns as $column)<th scope="col">{{ $column }}</th>@endforeach</tr></thead>
    <tbody>{{ $slot }}</tbody>
</table>
