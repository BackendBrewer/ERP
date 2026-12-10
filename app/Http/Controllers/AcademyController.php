<?php

namespace App\Http\Controllers;

use App\Models\Academy;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class AcademyController extends Controller
{

    public function index()
    {
        $academies = Academy::query()->latest('id')->paginate(12, ['id', 'name', 'address', 'contact', 'logo']);
        return view('superadmin.academies', compact('academies'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'academy_name' => 'required|string|max:255',
            'address' => 'nullable|string',
            'contact' => 'nullable|string',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,svg|max:2048',
            'principal_name' => 'required|string|max:255',
            'principal_email' => 'required|email|unique:users,email',
            'principal_password' => 'required|min:8',
        ]);

        $logoPath = null;
        if ($request->hasFile('logo')) {
            $logoPath = $request->file('logo')->store('academy_logos', 'public');
        }

        DB::transaction(function () use ($request, $logoPath) {
            $academy = Academy::create([
                'name' => $request->academy_name,
                'address' => $request->address,
                'contact' => $request->contact,
                'logo' => $logoPath,
            ]);

            $principal = User::create([
                'name' => $request->principal_name,
                'email' => $request->principal_email,
                'password' => Hash::make($request->principal_password),
                'academy_id' => $academy->id,
            ]);

            $principal->assignRole('Principal');
        });

        return back()->with('success', 'Academy aur Principal successfully create ho gaye hain!');
    }
}
