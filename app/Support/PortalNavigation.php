<?php

namespace App\Support;

use App\Models\User;

class PortalNavigation
{
    public static function for(User $user): array
    {
        $items = [[$user->dashboardRoute(), 'Dashboard', 'grid', $user->dashboardRoute()]];

        if ($user->hasRole('Superadmin')) {
            $items[] = ['superadmin.academies.index', 'Manage Academies', 'building', 'superadmin.academies.*'];

            return $items;
        }

        if (! $user->academy_id) {
            return $items;
        }

        $modules = [
            'view staff' => [['hr.index', 'HR & Staff', 'users', 'hr.*']],
            'view classes' => [['classes.index', 'Classes & Sections', 'layers', 'classes.*']],
            'view subjects' => [['subjects.index', 'Subjects', 'book', 'subjects.*']],
            'manage admissions' => [['admission.create', 'New Admission', 'add-user', 'admission.*']],
            'view inquiries' => [['inquiries.index', 'Admission Inquiries', 'inbox', 'inquiries.*']],
            'view students' => [
                ['students.find', 'Find Student', 'search', 'students.find'],
                ['students.index', 'Students Directory', 'students', ['students.index', 'students.show', 'students.edit', 'students.create']],
            ],
        ];

        foreach ($modules as $ability => $links) {
            if ($user->can($ability)) {
                array_push($items, ...$links);
            }
        }

        $leadership = $user->hasAnyRole(['Principal', 'Vice Principal']);

        if ($leadership || $user->can('manage attendance')) {
            $items[] = ['attendance.students', 'Mark Attendance', 'check', 'attendance.students'];
            $items[] = ['attendance.proofread', 'Proofread Absent SMS', 'message', 'attendance.proofread'];
            $items[] = ['leaves.index', 'Manage Leaves', 'calendar', 'leaves.*'];
        }

        if ($leadership) {
            $items[] = ['settings.academy', 'Settings', 'gear', 'settings.academy'];
        }

        return $items;
    }
}
