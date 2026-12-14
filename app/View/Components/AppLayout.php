<?php

namespace App\View\Components;

use App\Support\PortalNavigation;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\Component;
use Illuminate\View\View;

class AppLayout extends Component
{
    public function __construct(public string $title = 'Academy Portal') {}

    public function render(): View
    {
        $account = Auth::user()->loadMissing('academy:id,name,logo,address,contact,letterhead');

        return view('layouts.app', [
            'account' => $account,
            'navigation' => PortalNavigation::for($account),
            'today' => today(),
        ]);
    }
}
