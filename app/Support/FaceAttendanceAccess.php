<?php

namespace App\Support;

use App\Models\User;
use Spatie\Permission\Models\Permission;

final class FaceAttendanceAccess
{
    public const PERMISSION = 'use face attendance';

    public static function grantedTo(User $user): bool
    {
        return $user->academy_id !== null
            && $user->is_active !== false
            && $user->hasRole('Class Coordinator')
            && self::directGrant($user) !== null;
    }

    public static function directGrant(User $user): ?Permission
    {
        return $user->permissions()
            ->where('permissions.name', self::PERMISSION)
            ->where('permissions.guard_name', 'web')
            ->first();
    }
}
