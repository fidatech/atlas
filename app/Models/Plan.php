<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

class Plan extends Model
{
    use CentralConnection;

    protected $guarded = [];

    protected $casts = ['features' => 'array', 'is_active' => 'boolean', 'price' => 'decimal:2'];
}
