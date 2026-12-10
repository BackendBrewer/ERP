<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Leave extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'start_date' => 'date',
        'end_date'   => 'date',
    ];

    // Polymorphic Relationship (Yeh automatic check karega k leave Student ki h ya User/Staff ki)
    public function leaveable()
    {
        return $this->morphTo();
    }

    // Kis admin/principal ne leave approve ki
    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}