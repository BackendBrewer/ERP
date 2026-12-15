<?php

namespace App\Support;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class ExaminationAccess
{
    public const PERIOD_RULES = ['month' => 'required|integer|between:1,12', 'year' => 'required|integer|between:1900,9999'];

    public static function period(array $filters): array
    {
        $start = CarbonImmutable::create((int) $filters['year'], (int) $filters['month'], 1);

        return [$start->toDateString(), $start->endOfMonth()->toDateString()];
    }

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
