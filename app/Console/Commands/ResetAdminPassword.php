<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class ResetAdminPassword extends Command
{
    protected $signature = 'admin:password';

    protected $description = 'Mengganti kata sandi akun administrator SHIRUBE';

    public function handle(): int
    {
        $admins = User::where('is_admin', true)
            ->orderBy('id')
            ->get(['id', 'name', 'email']);

        if ($admins->isEmpty()) {
            $this->error(
                'Belum ada akun administrator. '
                . 'Buat dulu dengan: php artisan admin:create'
            );

            return self::FAILURE;
        }

        $this->info('Akun administrator yang terdaftar:');

        foreach ($admins as $admin) {
            $this->line('  - ' . $admin->email . ' (' . $admin->name . ')');
        }

        $email = trim((string) $this->ask(
            'Email admin yang kata sandinya mau diganti',
            $admins->first()->email
        ));

        $user = $admins->firstWhere('email', $email);

        if ($user === null) {
            $this->error('Email itu bukan akun administrator.');

            return self::FAILURE;
        }

        // secret() menyembunyikan ketikan, jadi kata sandinya
        // tidak tertinggal di layar maupun riwayat terminal.
        $password = (string) $this->secret('Kata sandi baru');
        $konfirmasi = (string) $this->secret('Ulangi kata sandi baru');

        if (strlen($password) < 12) {
            $this->error('Kata sandi admin minimal 12 karakter.');

            return self::FAILURE;
        }

        if ($password !== $konfirmasi) {
            $this->error('Konfirmasi kata sandi tidak sama.');

            return self::FAILURE;
        }

        User::whereKey($user->id)->update([
            'password' => Hash::make($password),
        ]);

        $this->info('Kata sandi untuk ' . $user->email . ' berhasil diganti.');

        return self::SUCCESS;
    }
}
