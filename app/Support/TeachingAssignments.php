<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class TeachingAssignments
{
    public static function for(User $teacher): Builder
    {
        return DB::table('teacher_subject_allocations as assignment')
            ->join('sections', 'sections.id', '=', 'assignment.section_id')
            ->join('academic_classes as classes', 'classes.id', '=', 'sections.academic_class_id')
            ->join('subjects', 'subjects.id', '=', 'assignment.subject_id')
            ->where('assignment.user_id', $teacher->id)
            ->where('classes.academy_id', $teacher->academy_id)
            ->where('subjects.academy_id', $teacher->academy_id)
            ->whereExists(DB::table('subject_subject_group as enrollment')
                ->join('subject_groups', 'subject_groups.id', '=', 'enrollment.subject_group_id')
                ->whereColumn('enrollment.subject_id', 'assignment.subject_id')
                ->whereColumn('subject_groups.academic_class_id', 'classes.id')
                ->whereColumn('subject_groups.academy_id', 'classes.academy_id')
                ->selectRaw('1'));
    }

    public static function options(User $teacher, string $permission): Builder
    {
        return self::for($teacher)->where('assignment.'.$permission, true)
            ->select('assignment.id', 'assignment.section_id', 'assignment.subject_id',
                'classes.id as class_id', 'classes.name as class_name', 'sections.name as section_name', 'subjects.name as subject_name')
            ->orderBy('classes.name')->orderBy('sections.name')->orderBy('subjects.name');
    }
}
