@props(['title' => null, 'href' => null, 'linkLabel' => 'Lihat semua'])
<section {{ $attributes->class('ws-panel') }}>
    @if ($title)
        <div class="ws-section-head">
            <h2>{{ $title }}</h2>
            @if ($href)<a class="ws-inline" href="{{ $href }}">{{ $linkLabel }}<x-icon name="chevron-right" /></a>@endif
        </div>
    @endif
    {{ $slot }}
</section>
