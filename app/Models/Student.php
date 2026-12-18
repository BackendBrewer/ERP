<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Student extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::saving(function (Student $student) {
            if ($student->isDirty('status')) {
                $student->status_changed_at = in_array($student->status, ['Pass out', 'Struck off'], true) ? now() : null;
            }
        });
        static::saved(function (Student $student) {
            if ($student->wasRecentlyCreated || $student->wasChanged(['status', 'academic_class_id', 'section_id', 'subject_group_id', 'deleted_at'])) {
                app(\App\Services\AcademicSessions::class)->sync($student);
            }
        });
        static::deleted(fn (Student $student) => app(\App\Services\AcademicSessions::class)->sync($student));
    }

    public function scopeWithPlacementDetails(Builder $query, int $academyId, bool $includeGroup = false): Builder
    {
        $class = fn ($query) => $query->where('academy_id', $academyId)->select('id', 'name');
        $query->with([
            'academicClass' => $class,
            'section' => fn ($query) => $query->whereHas('academicClass', fn ($class) => $class->where('academy_id', $academyId))
                ->select('id', 'name', 'academic_class_id'),
        ]);

        return $includeGroup
            ? $query->with(['subjectGroup' => $class])
            : $query;
    }

    public function academicClass()
    {
        return $this->belongsTo(AcademicClass::class, 'academic_class_id');
    }

    public function section()
    {
        return $this->belongsTo(Section::class, 'section_id');
    }

    public function subjectGroup()
    {
        return $this->belongsTo(SubjectGroup::class);
    }
}
