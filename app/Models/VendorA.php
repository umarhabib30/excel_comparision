<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VendorA extends Model
{
    use HasFactory;

    protected $fillable = [
        'combined_id',
        'npa',
        'nxx',
        'rate_inter',
        'rate_intra',
        'source',
    ];
}
