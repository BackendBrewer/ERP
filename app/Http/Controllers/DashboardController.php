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
        $navigation = PortalNavigation::for($user);
        $dashboard = $data->forRoute($user, $route);

        if ($route === 'teacher.dashboard') {
            $dashboard['shortcuts'] = array_column(array_filter($navigation, fn ($item) => in_array($item[0], [
                'teacher.attendance.index', 'teacher.announcements.index',
            ], true)), 0);
        }

        return view('dashboard', [
            ...$dashboard,
            'user' => $user,
            'navigation' => $navigation,
        ]);
    }
}
