<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'academy_id', 'phone', 'qualification', 'joining_date', 'is_active', 'photo'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasRoles;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function academy() 
    { 
        return $this->belongsTo(Academy::class); 
    }

    public function dashboardRoute(): string
    {
        return match (true) {
            $this->hasRole('Superadmin') => 'superadmin.dashboard',
            $this->hasRole('Principal') => 'principal.dashboard',
            $this->hasRole('Vice Principal') => 'vc.dashboard',
            $this->hasRole('Reception Coordinator') => 'coordinator.reception_dashboard',
            $this->hasRole('Class Coordinator') => 'coordinator.class_dashboard',
            $this->hasRole('Teacher') => 'teacher.dashboard',
            default => 'dashboard',
        };
    }

    public function canAccessAcademy(): bool
    {
        return $this->is_active !== false && ($this->academy_id === null
            || $this->academy?->is_enabled
            || $this->hasRole('Superadmin'));
    }

    public function canManageAcademyAttendance(): bool
    {
        return $this->academy_id !== null && (
            $this->hasAnyRole(['Principal', 'Vice Principal'])
            || (! $this->hasRole('Teacher') && $this->can('manage attendance'))
        );
    }

    public function assignedClasses()
    {
        return $this->belongsToMany(AcademicClass::class, 'academic_class_user')
                    ->withPivot('can_view_students', 'can_mark_attendance', 'can_view_fee_reports')
                    ->withTimestamps();
    }

    public function hasGlobalAcademicAccess()
    {
        return $this->hasAnyRole(['Principal', 'Vice Principal', 'Reception Coordinator']);
    }

    public function assignedSections()
    {
        return $this->belongsToMany(Section::class, 'section_user')
                    ->withPivot('can_view_students', 'can_mark_attendance', 'can_manage_results')
                    ->withTimestamps();
    }

    public function assignedSubjects()
    {
        return $this->belongsToMany(Subject::class, 'teacher_subject_allocations')
                    ->withPivot('section_id', 'can_view_students', 'can_mark_attendance', 'can_send_announcements')
                    ->withTimestamps();
    }
}
