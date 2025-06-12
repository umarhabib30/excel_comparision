<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JobStatus extends Model
{
    use HasFactory;
     protected $fillable=[
        'comparison_done',
        'vendor_a_records',
        'vendor_b_records',
        'file_path',
    ];
}
