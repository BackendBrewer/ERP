<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('erp:create-superadmin {email} {name}', function () {
    $data = validator([
        'email' => strtolower(trim($this->argument('email'))),
        'name' => $this->argument('name'),
        'password' => $this->secret('Password'),
        'password_confirmation' => $this->secret('Confirm password'),
    ], [
        'email' => ['required', 'email', 'max:255', 'unique:users,email'],
        'name' => ['required', 'string', 'max:255'],
        'password' => ['required', 'string', 'confirmed', Password::defaults()],
    ])->validate();

    DB::transaction(function () use ($data) {
        User::create($data)->assignRole(Role::findOrCreate('Superadmin', 'web'));
    });

    $this->info('Superadmin created.');
})->purpose('Provision a superadmin with a password entered at a hidden prompt');

Artisan::command('erp:protect-photos', function () {
    $public = Storage::disk('public');
    $private = Storage::disk('local');
    $moved = $failed = 0;

    foreach (['student_photos', 'staff_photos'] as $directory) {
        foreach ($public->getDriver()->listContents($directory, false) as $entry) {
            if (! $entry->isFile()) {
                continue;
            }
            $path = $entry->path();
            if (! $private->exists($path)) {
                $stream = $public->readStream($path);
                if (! is_resource($stream) || ! $private->put($path, $stream)) {
                    if (is_resource($stream)) {
                        fclose($stream);
                    }
                    $failed++;
                    continue;
                }
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }

            $checksum = $public->checksum($path);
            if (! $checksum || $checksum !== $private->checksum($path) || ! $public->delete($path)) {
                $failed++;
                continue;
            }
            $moved++;
        }
    }

    $this->info("$moved photos moved to private storage. $failed files require review.");

    return $failed ? 1 : 0;
})->purpose('Move existing staff and student photos to private storage');
