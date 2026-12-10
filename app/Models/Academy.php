<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Academy extends Model
{
    protected $fillable = [
        'name', 'address', 'contact', 'logo', 'status', 
        'principal_is_employee', 'default_staff_in_time', 'default_staff_out_time', 
        'latitude', 'longitude', 'allowed_radius'
    ];
}
