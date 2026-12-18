<?php

return [
    'required' => ':Attribute wajib diisi.',
    'email' => 'Masukkan alamat email yang valid.',
    'uuid' => 'Kode permintaan tidak valid. Muat ulang formulir dan coba lagi.',
    'string' => ':Attribute harus berupa teks.',
    'integer' => ':Attribute harus berupa bilangan bulat.',
    'numeric' => ':Attribute harus berupa angka.',
    'min' => [
        'numeric' => ':Attribute minimal :min.',
        'string' => ':Attribute minimal :min karakter.',
    ],
    'max' => [
        'numeric' => ':Attribute tidak boleh lebih dari :max.',
        'string' => ':Attribute tidak boleh lebih dari :max karakter.',
    ],
    'between' => [
        'numeric' => ':Attribute harus antara :min dan :max.',
        'string' => 'Panjang :attribute harus antara :min dan :max karakter.',
    ],
    'unique' => ':Attribute sudah digunakan.',
    'exists' => ':Attribute tidak ditemukan.',
    'in' => 'Pilihan :attribute tidak valid.',
    'date' => 'Masukkan tanggal yang valid.',
    'date_format' => 'Format :attribute tidak valid. Gunakan tahun-bulan-tanggal.',
    'after_or_equal' => ':Attribute harus sama dengan atau setelah :date.',
    'before_or_equal' => ':Attribute harus sama dengan atau sebelum :date.',
    'regex' => 'Format :attribute tidak valid.',
    'alpha_dash' => ':Attribute hanya boleh berisi huruf, angka, tanda hubung dan garis bawah.',
    'prohibited' => ':Attribute tidak boleh diisi.',
    'attributes' => [
        'email' => 'email', 'password' => 'kata sandi',
        'name' => 'nama', 'sku' => 'SKU', 'unit' => 'satuan',
        'category_id' => 'kategori', 'min_stock' => 'batas minimum',
        'product_id' => 'produk', 'stock' => 'stok',
        'expected_stock' => 'stok awal', 'request_id' => 'kode permintaan',
        'quantity' => 'jumlah', 'type' => 'jenis mutasi', 'note' => 'catatan',
        'status' => 'status', 'start' => 'tanggal awal', 'end' => 'tanggal akhir',
        'q' => 'pencarian', 'page' => 'halaman',
    ],
];
