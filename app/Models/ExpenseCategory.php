<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExpenseCategory extends Model
{
    protected $fillable = ['name', 'slug', 'area', 'accounting_account', 'is_deductible_default', 'is_active'];

    protected function casts(): array
    {
        return ['is_deductible_default' => 'boolean', 'is_active' => 'boolean'];
    }
}
