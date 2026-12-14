<?php

namespace App\Http\Controllers;

use App\Support\TeachingAssignments;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ClassAnnouncementController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $leadership = $user->hasAnyRole(['Principal', 'Vice Principal']);
        $assignments = TeachingAssignments::for($user);
        abort_unless($user->academy_id && ($leadership || ($user->hasRole('Teacher') && $assignments->exists())), 403);

        $query = DB::table('class_announcements as notice')
            ->join('sections', 'sections.id', '=', 'notice.section_id')
            ->join('academic_classes as classes', 'classes.id', '=', 'sections.academic_class_id')
            ->join('subjects', 'subjects.id', '=', 'notice.subject_id')
            ->leftJoin('users as publisher', 'publisher.id', '=', 'notice.published_by')
            ->where('notice.academy_id', $user->academy_id)
            ->where('classes.academy_id', $user->academy_id)
            ->where('subjects.academy_id', $user->academy_id);

        if (! $leadership) {
            $query->whereExists($assignments
                ->whereColumn('assignment.section_id', 'notice.section_id')
                ->whereColumn('assignment.subject_id', 'notice.subject_id')->selectRaw('1'));
        }

        $announcements = $query->latest('notice.created_at')->orderByDesc('notice.id')->paginate(12, [
            'notice.id', 'notice.title', 'notice.body', 'notice.created_at',
            'publisher.name as publisher_name', 'classes.name as class_name',
            'sections.name as section_name', 'subjects.name as subject_name',
        ]);

        return view('teacher.announcement-feed', compact('announcements'));
    }
}
