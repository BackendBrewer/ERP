<?php

namespace App\Http\Controllers;

use App\Services\CommunicationDelivery;
use Illuminate\Http\Request;

final class CommunicationReceiptController extends Controller
{
    public function __invoke(Request $request, CommunicationDelivery $delivery)
    {
        $secret = (string) config('services.communication.webhook_secret');
        $timestamp = (string) $request->header('X-Communication-Timestamp', '');
        $signature = (string) $request->header('X-Communication-Signature', '');
        $raw = $request->getContent();

        abort_unless(strlen($secret) >= 32 && strlen($raw) <= 8192
            && preg_match('/\A[0-9]{10}\z/', $timestamp)
            && abs(now()->timestamp - (int) $timestamp) <= 300
            && hash_equals(hash_hmac('sha256', $timestamp.'.'.$raw, $secret), $signature), 401);

        $data = $request->validate([
            'client_reference' => 'required|uuid', 'id' => 'required|string|max:128',
            'status' => 'required|in:delivered,undelivered',
        ]);
        $delivery->applyReceipt($data['client_reference'], $data['id'], $data['status']);

        return response()->noContent();
    }
}
