<?php

namespace App\Http\Controllers\Principal;

use App\Http\Controllers\Controller;
use App\Services\WhatsAppWebBridge;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SettingController extends Controller
{
    public function index(WhatsAppWebBridge $bridge)
    {
        // Get current logged in user's academy
        $academy = Auth::user()->academy;
        return view('settings.academy', ['academy' => $academy, 'whatsAppConfigured' => $bridge->configured()]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'default_staff_in_time'  => 'nullable|date_format:H:i',
            'default_staff_out_time' => 'nullable|date_format:H:i',
            'latitude'               => 'nullable|numeric|between:-90,90',
            'longitude'              => 'nullable|numeric|between:-180,180',
            'allowed_radius'         => 'required|integer|between:10,65535',
            'principal_is_employee'  => 'required|boolean',
        ]);

        $academy = Auth::user()->academy;
        
        $academy->update([
            'default_staff_in_time'  => $request->default_staff_in_time,
            'default_staff_out_time' => $request->default_staff_out_time,
            'latitude'               => $request->latitude,
            'longitude'              => $request->longitude,
            'allowed_radius'         => $request->allowed_radius,
            'principal_is_employee'  => $request->principal_is_employee,
        ]);

        return back()->with('success', 'Academy timings and location updated successfully!');
    }
}
