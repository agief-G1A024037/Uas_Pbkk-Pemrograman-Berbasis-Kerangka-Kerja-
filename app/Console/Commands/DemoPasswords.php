<?php

namespace App\Console\Commands;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class DemoPasswords extends Command
{
    protected $signature = 'demo:passwords';

    protected $description = 'Atur kata sandi kedua akun demo Warung Pagi secara lokal';

    public function handle(): int
    {
        if (! app()->environment(['local', 'testing']) || ! $this->input->isInteractive()) {
            $this->error('Jalankan secara interaktif di lingkungan lokal.');

            return self::FAILURE;
        }

        $users = [];
        foreach (DatabaseSeeder::ACCOUNTS as $role => [, $email]) {
            $user = User::where('email', $email)->where('role', $role)->first();
            if (! $user) {
                $this->error('Akun demo belum tersedia. Jalankan php artisan db:seed dahulu.');

                return self::FAILURE;
            }

            do {
                $password = (string) $this->secret("Kata sandi baru untuk {$email} (minimal 12 karakter, maksimal 72 bita)", false);
                if (mb_strlen($password) < 12 || strlen($password) > 72) {
                    $this->error('Panjang kata sandi tidak sesuai.');

                    continue;
                }
                if ($this->secret('Ulangi kata sandi', false) === $password) {
                    break;
                }
                $this->error('Kedua kata sandi tidak sama.');
            } while (true);

            $user->password = $password;
            $users[] = $user;
        }

        DB::transaction(function () use ($users) {
            foreach ($users as $user) {
                $user->save();
            }
        });
        $this->info('Kata sandi kedua akun demo berhasil diperbarui.');

        return self::SUCCESS;
    }
}
