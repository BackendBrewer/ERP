<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class ExaminationAccess
{
    public static function sections(User $user, string $permission = 'can_manage_results'): Builder
    {
        $sections = DB::table('sections')->join('academic_classes as classes', 'classes.id', '=', 'sections.academic_class_id')
            ->where('classes.academy_id', $user->academy_id);

        if ($user->academy_id && ($user->hasAnyRole(['Principal', 'Vice Principal'])
            || ($user->hasRole('Reception Coordinator') && ! $user->hasRole('Class Coordinator')))) {
            return $sections;
        }

        return $sections->whereIn('sections.id', $user->academy_id && $user->hasRole('Class Coordinator')
            ? SectionAssignments::for($user)->where('assignment.'.$permission, true)->select('assignment.section_id')
            : []);
    }

    public static function canManage(User $user): bool
    {
        return $user->academy_id && $user->hasAnyRole(['Principal', 'Vice Principal', 'Class Coordinator']);
    }
}
