<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class CreateDirectorCommand extends Command
{
    protected $signature = 'gercep:create-director
        {--code=DIR-001 : Kode karyawan direktur}
        {--name= : Nama lengkap}
        {--email= : Email untuk login Google (opsional di masa depan)}
        {--password= : Password minimal 8 karakter}
        {--if-empty : Hanya buat akun jika database belum memiliki user}';

    protected $description = 'Membuat akun Direktur/Admin pertama untuk Gercep';

    public function handle(): int
    {
        if ($this->option('if-empty') && User::query()->exists()) {
            $this->info('Database sudah memiliki user; pembuatan akun dilewati.');

            return self::SUCCESS;
        }

        $code = strtoupper($this->option('code') ?: text('Kode karyawan', default: 'DIR-001', required: true));
        $name = $this->option('name') ?: text('Nama lengkap', required: true);
        $email = strtolower($this->option('email') ?: text('Email', required: true));
        $plainPassword = $this->option('password') ?: password('Password (min. 8 karakter)', required: true);

        $validator = Validator::make([
            'employee_code' => $code,
            'name' => $name,
            'email' => $email,
            'password' => $plainPassword,
        ], [
            'employee_code' => ['required', 'max:20', 'regex:/^[A-Z]{2,6}-\d{3}$/', Rule::unique('users', 'employee_code')],
            'name' => ['required', 'max:120'],
            'email' => ['required', 'email', 'max:160', Rule::unique('users', 'email')],
            'password' => ['required', 'min:8'],
        ], [
            'employee_code.regex' => 'Format kode harus seperti DIR-001.',
            'employee_code.unique' => 'Kode karyawan sudah dipakai.',
            'email.unique' => 'Email sudah dipakai.',
            'password.min' => 'Password minimal 8 karakter.',
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::create([
            'employee_code' => $code,
            'name' => $name,
            'email' => $email,
            'role' => User::ROLE_DIRECTOR,
            'password' => $plainPassword,
            'is_active' => true,
        ]);

        $user->forceFill(['email_verified_at' => now()])->save();

        $this->info("Akun Direktur berhasil dibuat: {$user->employee_code} ({$user->name}).");

        return self::SUCCESS;
    }
}
