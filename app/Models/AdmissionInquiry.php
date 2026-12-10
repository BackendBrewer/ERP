<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdmissionInquiry extends Model
{
    protected $fillable = [
        'academy_id',
        'name',
        'father_name',
        'phone',
        'academic_class_id',
        'remarks',
        'status',
    ];

    public function academy()
    {
        return $this->belongsTo(Academy::class);
    }

    public function academicClass()
    {
        return $this->belongsTo(AcademicClass::class, 'academic_class_id');
    }
}
