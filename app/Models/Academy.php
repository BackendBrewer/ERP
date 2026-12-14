<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Academy extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name', 'address', 'contact', 'logo', 'letterhead', 'is_enabled',
        'principal_is_employee', 'default_staff_in_time', 'default_staff_out_time',
        'latitude', 'longitude', 'allowed_radius',
    ];

    protected function casts(): array
    {
        return ['is_enabled' => 'boolean'];
    }

    public function principals(): HasMany
    {
        return $this->hasMany(User::class)->whereHas('roles', fn ($roles) => $roles->where('name', 'Principal'));
    }
}
