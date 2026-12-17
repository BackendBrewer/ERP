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

        if ($user->canManageAcademyAttendance()) {
            $items[] = ['attendance.students', 'Mark Attendance', 'check', 'attendance.students'];
            $items[] = ['attendance.proofread', 'Proofread Absent SMS', 'message', 'attendance.proofread'];
            $items[] = ['leaves.index', 'Manage Leaves', 'calendar', 'leaves.*'];
        }

        if ($user->academy_id) {
            $items[] = ['communication.index', 'Communication', 'message', 'communication.*'];
        }

        if ($user->can('view fee')) {
            $items[] = ['fees.index', 'Fees & Cash Closing', 'book', 'fees.*'];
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
