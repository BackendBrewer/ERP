<?php

namespace App\Http\Controllers;

use App\Support\DashboardData;
use App\Support\PortalNavigation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, DashboardData $data): View|RedirectResponse
    {
        $route = $request->user()->dashboardRoute();

        return $route === 'dashboard' ? $this->show($request, $data) : redirect()->route($route);
    }

    public function show(Request $request, DashboardData $data): View
    {
        $user = $request->user();
        $route = $request->route()->getName();
        $user->loadMissing('academy:id,name,logo');

        return view('dashboard', [
            ...$data->forRoute($user, $route),
            'user' => $user,
            'navigation' => PortalNavigation::for($user),
        ]);
    }
}
