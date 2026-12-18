@php
    $account = auth()->user();
    $nav = [
        ['dashboard', 'Dasbor', 'dashboard'],
        ['products.index', 'Produk', 'products.*'],
        ['restock.index', 'Isi ulang', 'restock.*'],
        ['movements.index', 'Riwayat', 'movements.index', 'movements.show'],
    ];
    if ($account->isOwner()) {
        $nav[] = ['categories.index', 'Kategori', 'categories.*'];
    }
@endphp
<header class="ws-header">
    <div class="ws-container ws-bar">
        <a class="ws-home" href="{{ route('dashboard') }}" aria-label="RuangStok, dasbor"><x-brand /></a>
        <button type="button" class="ws-menu" aria-controls="navigasi" aria-expanded="false" aria-label="Menu navigasi">
            <x-icon name="menu" /><x-icon name="x" />
        </button>
        <nav id="navigasi" aria-label="Navigasi utama">
            @foreach ($nav as $item)
                <a href="{{ route($item[0]) }}" @if(request()->routeIs(...array_slice($item, 2))) aria-current="page" @endif>{{ $item[1] }}</a>
            @endforeach
        </nav>
        <div class="ws-account">
            <x-icon name="user-round" />
            <div>{{ $account->name }}<span class="ws-meta">{{ $account->isOwner() ? 'Pemilik' : 'Staf' }}</span></div>
        </div>
        <form action="{{ route('logout') }}" method="post">
            @csrf
            <button type="submit" class="ws-logout" aria-label="Keluar akun" title="Keluar akun">
                <x-icon name="log-out" /><span>Keluar</span>
            </button>
        </form>
    </div>
</header>
