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

        $assignedActions = match ($route) {
            'teacher.dashboard' => ['teacher.attendance.index', 'teacher.announcements.index'],
            'coordinator.class_dashboard' => ['coordinator.students.index', 'coordinator.attendance.index', 'examinations.index', 'attendance.report'],
            'principal.dashboard', 'vc.dashboard', 'coordinator.reception_dashboard' => ['examinations.index', 'attendance.report'],
            default => [],
        };
        if ($assignedActions) {
            $dashboard['shortcuts'] = array_unique([...$dashboard['shortcuts'], ...array_intersect($assignedActions, array_column($navigation, 0))]);
        }

        return view('dashboard', [
            ...$dashboard,
            'user' => $user,
            'navigation' => $navigation,
        ]);
    }
}
