<?php

namespace App\Http\Controllers;

use App\Support\TeachingAssignments;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use stdClass;

class TeacherActionController extends Controller
{
    public function announcements(Request $request): View
    {
        $assignments = TeachingAssignments::options($request->user(), 'can_send_announcements')->get();
        abort_if($assignments->isEmpty(), 403);

        return view('teacher.announcements', compact('assignments'));
    }

    public function publishAnnouncement(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'assignment' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:5000'],
        ]);

        DB::transaction(function () use ($request, $data) {
            $assignment = $this->authorizedAssignment($request, 'can_send_announcements', $data['assignment']);
            DB::table('class_announcements')->insert([
                'academy_id' => $request->user()->academy_id,
                'section_id' => $assignment->section_id,
                'subject_id' => $assignment->subject_id,
                'published_by' => $request->user()->id,
                'title' => $data['title'],
                'body' => $data['body'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return redirect()->route('announcements.index')->with('success', 'Announcement published.');
    }

    private function authorizedAssignment(Request $request, string $permission, int $id): stdClass
    {
        $assignment = TeachingAssignments::options($request->user(), $permission)
            ->where('assignment.id', $id)->lockForUpdate()->first();
        abort_unless($assignment, 403);

        return $assignment;
    }
}
