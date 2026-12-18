<?php

namespace App\Services;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockService
{
    /** Menerima data tervalidasi dari formulir atau seeder. */
    public function record(User $user, array $data): StockMovement
    {
        return DB::transaction(function () use ($user, $data) {
            $previous = StockMovement::where('request_id', $data['request_id'])->first();
            if ($previous) {
                return $this->replay($previous, $user, $data);
            }

            $before = (int) $data['expected_stock'];
            $quantity = (int) $data['quantity'];
            $incoming = $data['type'] === 'IN';
            $after = $before + ($incoming ? $quantity : -$quantity);

            // Satu UPDATE bersyarat: tidak ada celah baca-lalu-tulis. SoftDeletes
            // turut menambahkan syarat deleted_at IS NULL pada kueri ini.
            $product = Product::query()->whereKey($data['product_id'])->where('stock', $before);
            $changed = $incoming
                ? $product->where('stock', '<=', Product::MAX_STOCK - $quantity)->increment('stock', $quantity)
                : $product->where('stock', '>=', $quantity)->decrement('stock', $quantity);
            if ($changed !== 1) {
                $this->rejectChange($data['product_id'], $before);
            }

            return StockMovement::create([
                'request_id' => $data['request_id'],
                'product_id' => $data['product_id'],
                'user_id' => $user->getKey(),
                'type' => $data['type'],
                'quantity' => $quantity,
                'stock_before' => $before,
                'stock_after' => $after,
                'note' => $data['note'] ?? null,
            ]);
        }, 3);
    }

    private function replay(StockMovement $previous, User $user, array $data): StockMovement
    {
        if ($previous->user_id !== $user->getKey()
            || $previous->product_id !== (int) $data['product_id']
            || $previous->type !== $data['type']
            || $previous->quantity !== (int) $data['quantity']
            || $previous->stock_before !== (int) $data['expected_stock']
            || $previous->note !== ($data['note'] ?? null)) {
            throw ValidationException::withMessages([
                'request_id' => 'Kode transaksi sudah digunakan. Buka formulir baru untuk mencatat mutasi lain.',
            ]);
        }

        return $previous;
    }

    private function rejectChange(int $id, int $before): never
    {
        $product = Product::find($id);
        if (! $product) {
            throw ValidationException::withMessages(['product_id' => 'Pilih produk yang masih aktif.']);
        }

        if ($product->stock !== $before) {
            throw ValidationException::withMessages([
                'expected_stock' => "Stok telah berubah. Stok terbaru: {$product->stock} {$product->unit}. Periksa jumlah dan konfirmasi ulang.",
            ]);
        }

        throw ValidationException::withMessages([
            'quantity' => "Jumlah melebihi stok tersedia atau batas saldo. Stok saat ini: {$product->stock} {$product->unit}.",
        ]);
    }
}
