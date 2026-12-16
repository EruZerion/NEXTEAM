<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Criteria extends Model
{
    protected $table = 'criteria';

    protected $fillable = ['code', 'name', 'type', 'default_weight', 'sort_order', 'is_active'];

    protected $casts = ['default_weight' => 'decimal:4', 'is_active' => 'boolean'];
}
