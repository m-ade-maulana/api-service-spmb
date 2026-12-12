<?php

namespace App\Console\Commands;

use App\Models\Admin;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateAdmin extends Command
{
    protected $signature = 'admin:create';

    protected $description = 'Membuat akun administrator baru';

    public function handle(): int
    {
        $this->info('=== PEMBUATAN AKUN ADMIN ===');

        $name = $this->ask('Nama lengkap');
        $username = $this->ask('Username');
        $email = $this->ask('Email');
        $password = $this->secret('Password');

        $level = $this->choice(
            'Pilih level administrator',
            ['super_admin', 'admin', 'verifikator'],
            1
        );

        $validator = Validator::make([
            'name' => $name,
            'username' => $username,
            'email' => $email,
            'password' => $password,
            'level' => $level,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:50', 'unique:admins,username'],
            'email' => ['required', 'email', 'max:255', 'unique:admins,email'],
            'password' => ['required', 'string', 'min:8'],
            'level' => ['required', 'in:super_admin,admin,verifikator'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        Admin::create([
            'name' => $name,
            'username' => $username,
            'email' => $email,
            'password' => $password,
            'level' => $level,
            'is_active' => true,
        ]);

        $this->newLine();
        $this->info('Akun administrator berhasil dibuat!');

        $this->table(
            ['Nama', 'Username', 'Email', 'Level'],
            [[$name, $username, $email, $level]]
        );

        return self::SUCCESS;
    }
}
