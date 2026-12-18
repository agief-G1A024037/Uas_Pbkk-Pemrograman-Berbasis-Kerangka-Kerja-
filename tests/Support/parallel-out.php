<?php

use App\Models\Product;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

[, $path, $id] = $argv;
if (! $app->environment('testing') || ! is_file($path) || realpath(dirname($path)) !== realpath(sys_get_temp_dir())) {
    throw new RuntimeException('Hanya boleh dijalankan dengan database sementara.');
}
config(['database.connections.sqlite.database' => $path, 'database.connections.sqlite.url' => null]);
DB::purge('sqlite');
DB::setDefaultConnection('sqlite');
$user = User::sole();
$product = Product::sole();
$data = [
    'product_id' => $product->id, 'type' => 'OUT', 'quantity' => 5, 'expected_stock' => $product->stock,
    'request_id' => (string) Str::uuid(), 'note' => null,
];

// Kedua proses harus sudah membaca saldo 8 sebelum salah satunya boleh menulis.
touch($path.'.'.$id);
$deadline = microtime(true) + 15;
while (! is_file($path.'.'.(3 - $id))) {
    if (microtime(true) >= $deadline) {
        throw new RuntimeException('Proses kedua tidak siap.');
    }
    usleep(1000);
}

try {
    app(StockService::class)->record($user, $data);
    echo 'tersimpan';
} catch (ValidationException $exception) {
    if (! isset($exception->errors()['expected_stock'])) {
        throw $exception;
    }
    echo 'konflik';
}
