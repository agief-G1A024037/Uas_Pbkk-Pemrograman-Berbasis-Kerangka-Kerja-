@props(['item', 'primary' => false])
<x-ui.button :primary="$primary" icon="arrow-down-left"
    :href="route('movements.create', ['product_id' => $item->id, 'type' => 'IN', 'quantity' => $item->saran])">
    Catat barang masuk
</x-ui.button>
