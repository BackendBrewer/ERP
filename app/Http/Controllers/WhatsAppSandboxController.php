<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

final class WhatsAppSandboxController
{
    private const OUTCOMES = [
        'accepted' => 'Simulated: provider accepted the request. This does not mean delivered.',
        'rejected' => 'Simulated: provider rejected the request. Check the test settings before trying again.',
        'unknown' => 'Simulated: request timed out. Do not resend until its status is confirmed.',
    ];

    public function __invoke(Request $request): View
    {
        abort_unless(app()->environment('local', 'testing'), 404);

        $scenario = $request->isMethod('post')
            ? $request->validate(['scenario' => ['required', 'in:accepted,rejected,unknown']])['scenario']
            : null;

        return view('communication.whatsapp-sandbox', [
            'message' => 'Fee reminder: the fee for the selected month is overdue. Please contact the academy office.',
            'result' => $scenario === null ? null : self::OUTCOMES[$scenario],
        ]);
    }
}
