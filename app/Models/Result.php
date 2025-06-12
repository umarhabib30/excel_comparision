<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Result extends Model
{
    use HasFactory;
    protected $fillable=[
        'npa',
        'nxx',
        'rate_inter',
        'inter_source',
        'rate_intra',
        'intra_source',
        'is_same', 
    ];
}
