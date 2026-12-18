<?php

namespace App\Support;

use App\Models\User;

class PortalNavigation
{
    public static function grouped(array $navigation): array
    {
        if ($navigation === []) {
            return [];
        }

        $groups = [
            'Admissions' => ['add-user', ['admission.create', 'inquiries.index']],
            'Students' => ['students', ['students.find', 'students.index', 'coordinator.students.index', 'students.admissions-report', 'students.id-cards', 'students.passOut', 'students.struckOff']],
            'Fees' => ['book', ['fees.index', 'fees.reminders.history']],
            'Attendance & Leave' => ['calendar', ['attendance.students', 'teacher.attendance.index', 'coordinator.attendance.index', 'hr.face-attendance.index', 'attendance.report', 'attendance.proofread', 'leaves.index']],
            'Exams & Results' => ['check', ['examinations.index']],
            'Communication' => ['message', ['communication.index', 'teacher.announcements.index', 'announcements.index']],
            'Academy Setup' => ['gear', ['classes.index', 'subjects.index', 'academic-sessions.index', 'settings.academy']],
            'Staff & HR' => ['users', ['hr.index']],
        ];

        $links = array_column(array_slice($navigation, 1), null, 0);
        $menu = [$navigation[0]];
        foreach ($groups as $label => [$icon, $targets]) {
            $children = [];
            foreach ($targets as $target) {
                if (! isset($links[$target])) {
                    continue;
                }
                [, $childLabel, , $active] = $links[$target];
                array_push($children, ...($links[$target][4] ?? [[$target, $childLabel, $active]]));
                unset($links[$target]);
            }
            if ($children) {
                $patterns = array_merge(...array_map(fn (array $child) => (array) $child[2], $children));
                $menu[] = [$children[0][0], $label, $icon, $patterns, $children];
            }
        }

        return [...$menu, ...array_values($links)];
    }

    public static function quickActions(array $navigation, array $shortcuts): array
    {
        $available = array_column($navigation, null, 0);
        $daily = match ($navigation[0][0]) {
            'principal.dashboard' => ['admission.create', 'fees.index', 'attendance.students', 'hr.face-attendance.index', 'inquiries.index'],
            'coordinator.reception_dashboard' => ['inquiries.index', 'admission.create', 'fees.index', 'students.find'],
            'vc.dashboard' => ['attendance.students', 'attendance.report', 'examinations.index', 'leaves.index'],
            'teacher.dashboard' => ['teacher.attendance.index', 'teacher.announcements.index', 'announcements.index'],
            'coordinator.class_dashboard' => ['coordinator.attendance.index', 'coordinator.students.index', 'attendance.report', 'examinations.index'],
            default => [],
        };

        $actions = [];
        foreach (array_unique([...$daily, ...$shortcuts]) as $target) {
            if (isset($available[$target])) {
                $actions[] = $available[$target];
            }
        }

        return $actions;
    }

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
            'view staff' => [['hr.index', 'HR & Staff', 'users', ['hr.index', 'hr.show', 'hr.edit', 'hr.staff.*', 'hr.permissions*']]],
            'view classes' => [['classes.index', 'Classes & Sections', 'layers', 'classes.*']],
            'view subjects' => [['subjects.index', 'Subjects', 'book', 'subjects.*']],
            'manage admissions' => [['admission.create', 'New Admission', 'add-user', 'admission.*']],
            'view inquiries' => [['inquiries.index', 'Admission Inquiries', 'inbox', 'inquiries.*']],
            'view students' => [
                ['students.find', 'Find Student', 'search', 'students.find'],
                ['students.index', 'Students Directory', 'students', ['students.index', 'students.show', 'students.edit', 'students.create']],
                ['students.admissions-report', 'Admissions Report', 'calendar', 'students.admissions-report'],
                ['students.id-cards', 'Student ID Cards', 'students', 'students.id-cards'],
                ['students.passOut', 'Pass Out Students', 'students', 'students.passOut'],
                ['students.struckOff', 'Struck Off Students', 'students', 'students.struckOff'],
            ],
        ];

        foreach ($modules as $ability => $links) {
            if ($user->can($ability)) {
                array_push($items, ...$links);
            }
        }

        $leadership = $user->hasAnyRole(['Principal', 'Vice Principal']);

        if ($user->hasRole('Principal') && $user->can('view staff') && $user->can('manage permissions')) {
            $items[] = ['hr.face-attendance.index', 'Face Attendance', 'check', 'hr.face-attendance.*'];
        }

        if ($user->canManageAcademyAttendance()) {
            $items[] = ['attendance.students', 'Mark Attendance', 'check', 'attendance.students'];
            $items[] = ['attendance.proofread', 'Proofread Absent SMS', 'message', 'attendance.proofread'];
            $items[] = ['leaves.index', 'Manage Leaves', 'calendar', 'leaves.*'];
        }

        if ($user->academy_id) {
            $items[] = ['communication.index', 'Communication', 'message', 'communication.*'];
        }

        if ($user->can('view fee')) {
            $items[] = ['fees.index', 'Fees & Cash Closing', 'book', ['fees.index', 'fees.show', 'fees.print', 'fees.receipt', 'fees.bulk-print']];
            if ($user->can('send sms')) {
                $items[] = ['fees.reminders.history', 'Fee Reminder History', 'message', 'fees.reminders.*'];
            }
        }

        if ($user->can('manage settings')) {
            $items[] = ['academic-sessions.index', 'Academic Sessions', 'calendar', 'academic-sessions.*'];
        }

        if ($leadership || $user->can('manage settings')) {
            $items[] = ['settings.academy', 'Settings', 'gear', 'settings.academy'];
        }

        if ($user->hasRole('Teacher')) {
            $assignments = TeachingAssignments::for($user);
            if ((clone $assignments)->where('assignment.can_mark_attendance', true)->exists()) {
                $items[] = ['teacher.attendance.index', 'Mark Attendance', 'check', 'teacher.attendance.*'];
            }
            if ((clone $assignments)->where('assignment.can_send_announcements', true)->exists()) {
                $items[] = ['teacher.announcements.index', 'Publish Announcements', 'inbox', 'teacher.announcements.*'];
            }
            if ($assignments->exists()) {
                $items[] = ['announcements.index', 'Class Announcements', 'message', 'announcements.index'];
            }
        } elseif ($leadership) {
            $items[] = ['announcements.index', 'Class Announcements', 'message', 'announcements.index'];
        }

        if ($user->hasRole('Class Coordinator')) {
            $assignments = SectionAssignments::for($user);
            if ((clone $assignments)->where('assignment.can_view_students', true)->exists()) {
                $items[] = ['coordinator.students.index', 'View Students', 'students', 'coordinator.students.*'];
            }
            if ((clone $assignments)->where('assignment.can_mark_attendance', true)->exists()) {
                $items[] = ['coordinator.attendance.index', 'Mark Attendance', 'check', 'coordinator.attendance.*'];
            }
        }

        $reception = $user->hasRole('Reception Coordinator');
        if ($leadership || $reception || ExaminationAccess::sections($user)->exists()) {
            $children = ExaminationAccess::canManage($user) ? [
                ['examinations.index', 'Manage Award Lists', ['examinations.index', 'examinations.show']],
                ['examinations.awards.create', 'Add Award List', 'examinations.awards.create'],
                ['examinations.process', 'Process Result', 'examinations.process'],
                ['examinations.sms', 'Send Result SMS', 'examinations.sms'],
            ] : [['examinations.index', 'Published Results', ['examinations.index', 'examinations.show']]];
            $children[] = ['examinations.cards', 'Print Result Card', 'examinations.cards'];
            $children[] = ['examinations.sheet', 'Result Sheet Class Wise', 'examinations.sheet'];
            $items[] = ['examinations.index', 'Examination', 'check', 'examinations.*', $children];
        }
        if ($leadership || $reception || ExaminationAccess::sections($user, 'can_mark_attendance')->exists()) {
            $items[] = ['attendance.report', 'Attendance Reports', 'calendar', 'attendance.report'];
        }

        return $items;
    }
}
