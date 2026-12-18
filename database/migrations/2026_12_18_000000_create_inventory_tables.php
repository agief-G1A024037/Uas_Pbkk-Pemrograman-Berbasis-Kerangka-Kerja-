<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->collation('NOCASE')->unique();
            $table->timestamps();
        });

        // SQLite memakai tipe dinamis. CHECK menolak pecahan dan saldo di luar batas
        // meskipun penulisan melewati validasi HTTP.
        DB::statement(<<<'SQL'
            CREATE TABLE products (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                category_id INTEGER NOT NULL REFERENCES categories(id) ON DELETE RESTRICT,
                sku TEXT NOT NULL COLLATE NOCASE UNIQUE,
                name TEXT NOT NULL,
                unit TEXT NOT NULL,
                stock INTEGER NOT NULL DEFAULT 0 CHECK (typeof(stock) = 'integer' AND stock BETWEEN 0 AND 1000000000),
                min_stock INTEGER NOT NULL CHECK (typeof(min_stock) = 'integer' AND min_stock BETWEEN 1 AND 1000000),
                deleted_at DATETIME CHECK (deleted_at IS NULL OR stock = 0),
                created_at DATETIME,
                updated_at DATETIME
            )
        SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE stock_movements (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE RESTRICT,
                user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
                request_id TEXT NOT NULL COLLATE NOCASE UNIQUE,
                type TEXT NOT NULL CHECK (type IN ('IN', 'OUT')),
                quantity INTEGER NOT NULL CHECK (typeof(quantity) = 'integer' AND quantity BETWEEN 1 AND 1000000000),
                stock_before INTEGER NOT NULL CHECK (typeof(stock_before) = 'integer' AND stock_before BETWEEN 0 AND 1000000000),
                stock_after INTEGER NOT NULL CHECK (typeof(stock_after) = 'integer' AND stock_after BETWEEN 0 AND 1000000000),
                note TEXT CHECK (length(note) <= 500),
                created_at DATETIME NOT NULL,
                CHECK (stock_after = stock_before + CASE type WHEN 'IN' THEN quantity ELSE -quantity END)
            )
        SQL);

        Schema::table('products', function (Blueprint $table) {
            $table->index(['category_id', 'deleted_at']);
        });
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->index(['product_id', 'created_at', 'id']);
            $table->index(['user_id', 'created_at', 'id']);
            $table->index(['created_at', 'id']);
            $table->index(['type', 'created_at', 'product_id']);
        });

        // Pertahankan makna satuan dan catatan audit, termasuk sesudah pengarsipan.
        DB::statement(<<<'SQL'
            CREATE TRIGGER products_protect_unit BEFORE UPDATE OF unit ON products
            WHEN OLD.unit <> NEW.unit AND EXISTS (SELECT 1 FROM stock_movements WHERE product_id = OLD.id)
            BEGIN SELECT RAISE(ABORT, 'Satuan sudah digunakan dalam riwayat.'); END
        SQL);
        foreach (['UPDATE', 'DELETE'] as $action) {
            DB::statement("CREATE TRIGGER stock_movements_no_{$action} BEFORE {$action} ON stock_movements
                BEGIN SELECT RAISE(ABORT, 'Riwayat mutasi bersifat tetap.'); END");
        }
    }

    public function down(): void
    {
        DB::statement('DROP TRIGGER IF EXISTS products_protect_unit');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('products');
        Schema::dropIfExists('categories');
    }
};
