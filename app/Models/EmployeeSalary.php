<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Gaji tetap per anggota, dipakai sebagai isian awal penggajian. */
class EmployeeSalary extends Model
{
    protected $fillable = ['user_id', 'base_salary', 'allowance', 'bank_detail'];

    protected function casts(): array
    {
        return ['base_salary' => 'integer', 'allowance' => 'integer'];
    }
}
