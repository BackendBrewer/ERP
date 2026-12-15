<?php

namespace App\Http\Controllers;

use App\Models\Academy;
use App\Models\User;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class AcademyController extends Controller
{
    private const BRANDING_DIRECTORIES = [
        'logo' => 'academy_logos',
        'letterhead' => 'academy_letterheads',
    ];

    public function index(): View
    {
        $academies = Academy::query()->latest('id')->paginate(12, ['id', 'name', 'address', 'contact', 'logo', 'is_enabled']);

        return view('superadmin.academies', compact('academies'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            ...$this->academyRules(),
            'principal_name' => 'required|string|max:255',
            'principal_email' => 'required|email|max:255|unique:users,email',
            'principal_password' => ['required', 'string', Password::defaults()],
        ]);

        $this->withBrandingUploads($request, function (array $uploads) use ($data) {
            DB::transaction(function () use ($data, $uploads) {
                $academy = Academy::create([...$this->academyDetails($data), ...$uploads]);

                $principal = User::create([
                    'name' => $data['principal_name'],
                    'email' => $data['principal_email'],
                    'password' => Hash::make($data['principal_password']),
                    'academy_id' => $academy->id,
                ]);
                $principal->assignRole('Principal');
            });
        });

        return redirect()->route('superadmin.academies.index')->with('success', 'Academy and principal account created.');
    }

    public function show(Academy $academy): View
    {
        $academy->load('principals:id,academy_id,name,email');

        return view('superadmin.academy-details', compact('academy'));
    }

    public function edit(Academy $academy): View
    {
        return view('superadmin.academy-edit', compact('academy'));
    }

    public function update(Request $request, Academy $academy): RedirectResponse
    {
        $data = $request->validate([
            ...$this->academyRules(),
            'remove_logo' => 'sometimes|boolean',
            'remove_letterhead' => 'sometimes|boolean',
        ]);

        $replaced = $this->withBrandingUploads($request, function (array $uploads) use ($academy, $data) {
            return DB::transaction(function () use ($academy, $data, $uploads) {
                $current = Academy::query()->lockForUpdate()->findOrFail($academy->id);
                $changes = [...$this->academyDetails($data), ...$uploads];
                $replaced = [];

                foreach (array_keys(self::BRANDING_DIRECTORIES) as $field) {
                    if (! isset($uploads[$field]) && ! empty($data['remove_'.$field])) {
                        $changes[$field] = null;
                    }

                    if (array_key_exists($field, $changes) && $current->$field) {
                        $replaced[] = $current->$field;
                    }
                }

                $current->update($changes);

                return $replaced;
            });
        });
        Storage::disk('public')->delete($replaced);

        return redirect()->route('superadmin.academies.show', $academy)->with('success', 'Academy details updated.');
    }

    public function updateStatus(Request $request, Academy $academy): RedirectResponse
    {
        $request->validate(['is_enabled' => 'required|boolean']);

        $enabled = $request->boolean('is_enabled');
        $academy->update(['is_enabled' => $enabled]);

        return back(fallback: route('superadmin.academies.index'))
            ->with('success', $enabled ? 'Academy enabled.' : 'Academy disabled.');
    }

    public function destroy(Academy $academy): RedirectResponse
    {
        $academy->delete();

        return redirect()->route('superadmin.academies.index')->with('success', 'Academy deleted.');
    }

    private function academyRules(): array
    {
        return [
            'academy_name' => 'required|string|max:255',
            'address' => 'nullable|string|max:255',
            'contact' => 'nullable|string|max:255',
            'logo' => 'nullable|image|mimes:jpeg,png,webp|max:2048|dimensions:max_width=2048,max_height=2048',
            'letterhead' => 'nullable|image|mimes:jpeg,png,webp|max:5120|dimensions:max_width=4096,max_height=4096',
        ];
    }

    private function academyDetails(array $data): array
    {
        return [
            'name' => $data['academy_name'],
            'address' => $data['address'] ?? null,
            'contact' => $data['contact'] ?? null,
        ];
    }

    private function withBrandingUploads(Request $request, Closure $save): mixed
    {
        $uploads = [];

        try {
            foreach (self::BRANDING_DIRECTORIES as $field => $directory) {
                if ($request->hasFile($field)) {
                    $path = $request->file($field)->store($directory, 'public');
                    if ($path === false) {
                        throw new RuntimeException('Could not save academy '.$field.'.');
                    }

                    $uploads[$field] = $path;
                }
            }

            return $save($uploads);
        } catch (Throwable $exception) {
            Storage::disk('public')->delete(array_values($uploads));

            throw $exception;
        }
    }
}
