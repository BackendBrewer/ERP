<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AcademicClass extends Model
{
    protected $fillable = ['academy_id', 'name', 'start_time', 'end_time', 'late_margin_minutes'];

    public function sections()
    {
        return $this->hasMany(Section::class);
    }

    public function subjects()
    {
        // Yeh us class ke tamam groups k subjects le aayega
        return $this->hasManyThrough(Subject::class, SubjectGroup::class);
    }

    public function subjectGroups()
    {
        return $this->hasMany(SubjectGroup::class);
    }

    // 2. MAGIC: Yeh Accessor automatically $class->subjects call hone par chalega
    public function getSubjectsAttribute()
    {
        $allSubjects = collect();
        
        // Class k tamam groups k subjects ko combine karna
        foreach ($this->subjectGroups as $group) {
            $allSubjects = $allSubjects->merge($group->subjects);
        }
        
        // Agar ek subject 2 groups mein (e.g., Math in Science & Arts), tu duplicate remove kr dega
        return $allSubjects->unique('id');
    }
}
