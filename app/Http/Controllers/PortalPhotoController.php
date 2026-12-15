<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\User;
use App\Support\ExaminationAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PortalPhotoController extends Controller
{
    public function student(Request $request, int $id): StreamedResponse
    {
        $user = $request->user();
        $student = Student::where('academy_id', $user->academy_id)->findOrFail($id, ['id', 'section_id', 'photo']);
        abort_unless($user->can('view students') || (ExaminationAccess::canManage($user)
            && ExaminationAccess::sections($user)->where('sections.id', $student->section_id)->exists()), 404);

        return $this->photo($student->photo, 'student_photos');
    }

    public function staff(Request $request, int $id): StreamedResponse
    {
        $user = $request->user();
        if ($user->id === $id) {
            return $this->photo($user->photo, 'staff_photos');
        }
        abort_unless($user->academy_id && $user->can('view staff'), 404);
        $staff = User::where('academy_id', $user->academy_id)
            ->whereDoesntHave('roles', fn ($roles) => $roles->whereIn('name', ['Principal', 'Superadmin']))
            ->findOrFail($id, ['id', 'photo']);

        return $this->photo($staff->photo, 'staff_photos');
    }

    private function photo(?string $path, string $directory): StreamedResponse
    {
        abort_unless($path && preg_match('~\A'.$directory.'/[a-zA-Z0-9]+\.(?:jpeg|jpg|png|webp|gif|bmp)\z~', $path), 404);
        $disk = Storage::disk('local');
        if (! $disk->exists($path)) {
            $disk = Storage::disk('public');
        }
        abort_unless($disk->exists($path), 404);

        return $disk->response($path, headers: ['Cache-Control' => 'private, no-store']);
    }
}
