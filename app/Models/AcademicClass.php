<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AcademicClass extends Model
{
    protected $fillable = ['academy_id', 'name', 'start_time', 'end_time', 'late_margin_minutes'];

    public function defaultTuition(): int
    {
        $name = strtolower(trim($this->name));
        if (preg_match('/\bpre[\s-]*(?:9(?:th)?|matric)\b/', $name)) {
            return 4000;
        }
        if (preg_match('/\b(?:inter(?:mediate)?|hssc|11th|12th|f\.?\s*sc|i\.?\s*com|ics)\b|\b(?:1st|2nd|first|second)[\s-]+year\b|^(?:1st|2nd|11|12|xi|xii)$|\b(?:grade|class|year)[\s-]+(?:11|12|xi|xii)\b/', $name)) {
            return 7000;
        }
        if (preg_match('/\b(?:matric(?:ulation)?|ssc|9th|10th)\b|^(?:9|10|ix|x)$|\b(?:grade|class|year)[\s-]+(?:9|10|ix|x)\b/', $name)) {
            return 6000;
        }

        return 4000;
    }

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
