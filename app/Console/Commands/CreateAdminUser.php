<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class CreateAdminUser extends Command
{
    protected $signature = 'admin:create';

    protected $description = 'Membuat akun administrator SHIRUBE';

    public function handle(): int
    {
        $name = trim((string) $this->ask('Nama admin'));
        $email = trim((string) $this->ask('Email admin'));

        if ($name === '' ||
            !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Nama atau email tidak valid.');
            return self::FAILURE;
        }

        if (User::where('email', $email)->exists()) {
            $this->error('Email sudah digunakan.');
            return self::FAILURE;
        }

        $password = (string) $this->secret('Password admin');
        $confirmation = (string) $this->secret(
            'Konfirmasi password'
        );

        if (strlen($password) < 12) {
            $this->error('Password minimal 12 karakter.');
            return self::FAILURE;
        }

        if ($password !== $confirmation) {
            $this->error('Konfirmasi password tidak sama.');
            return self::FAILURE;
        }

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
        ]);

        $user->is_admin = true;
        $user->save();

        $this->info('Akun administrator berhasil dibuat!');

        return self::SUCCESS;
    }
}
