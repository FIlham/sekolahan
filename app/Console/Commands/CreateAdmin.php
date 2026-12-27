<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateAdmin extends Command
{
    protected $signature = 'school:create-admin';

    protected $description = 'Buat akun admin, misalnya admin pertama pada instalasi baru';

    public function handle(): int
    {
        $data = [
            'name' => $this->ask('Nama'),
            'email' => $this->ask('Email'),
            'password' => $this->secret('Password (min. 8 karakter, huruf besar-kecil, angka, simbol)'),
        ];
        $data['password_confirmation'] = $this->secret('Ulangi password');

        $validator = Validator::make($data, [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users',
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $admin = User::create([...$validator->safe()->only(['name', 'email', 'password']), 'role' => Role::Admin]);
        $this->info("Admin {$admin->email} dibuat.");

        return self::SUCCESS;
    }
}
