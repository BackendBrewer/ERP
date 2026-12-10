<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Subject extends Model
{
    //
    protected $fillable = ['academy_id', 'name'];

    public function groups()
    {
        return $this->belongsToMany(SubjectGroup::class);
    }
}
