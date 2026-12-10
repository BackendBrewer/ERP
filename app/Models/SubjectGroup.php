<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubjectGroup extends Model
{
    //
    protected $fillable = ['academy_id', 'academic_class_id', 'name'];

    public function academicClass()
    {
        return $this->belongsTo(AcademicClass::class, 'academic_class_id');
    }

    public function subjects()
    {
        return $this->belongsToMany(Subject::class, 'subject_subject_group');
    }
}
