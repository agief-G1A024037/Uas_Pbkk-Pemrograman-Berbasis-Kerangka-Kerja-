@props(['status'])
@php($icon = ['Aman' => 'circle-check', 'Menipis' => 'triangle-alert', 'Habis' => 'package-open'][$status])
<span class="ws-status"><x-icon :name="$icon" />{{ $status }}</span>
