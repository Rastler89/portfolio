<?php

namespace App\Models;

use App\Models\Concerns\HasUuidColumn;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Supplier extends Model
{
    use HasUuidColumn;
    use SoftDeletes;

    protected $fillable = ['name', 'legal_name', 'tax_id', 'email', 'website', 'country', 'default_expense_category_id', 'notes'];
}
