<?php

namespace App\Support;

use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder as StudentQuery;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use stdClass;

class SectionAssignments
{
    public static function for(User $user): Builder
    {
        return DB::table('section_user as assignment')
            ->join('sections', 'sections.id', '=', 'assignment.section_id')
            ->join('academic_classes as classes', 'classes.id', '=', 'sections.academic_class_id')
            ->where('assignment.user_id', $user->id)
            ->where('classes.academy_id', $user->academy_id)
            ->whereColumn('assignment.academic_class_id', 'classes.id');
    }

    public static function options(User $user, string $permission): Builder
    {
        return self::for($user)->where('assignment.'.$permission, true)
            ->select('assignment.id', 'assignment.section_id', 'classes.id as class_id',
                'classes.name as class_name', 'sections.name as section_name')
            ->orderBy('classes.name')->orderBy('sections.name')->orderBy('sections.id');
    }

    public static function students(User $user, stdClass $assignment): StudentQuery
    {
        return Student::where('academy_id', $user->academy_id)
            ->where('academic_class_id', $assignment->class_id)
            ->where('section_id', $assignment->section_id);
    }
}
