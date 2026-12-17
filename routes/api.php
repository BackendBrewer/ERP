<?php

use App\Http\Controllers\CommunicationReceiptController;
use Illuminate\Support\Facades\Route;

Route::post('/communication/sms-receipt', CommunicationReceiptController::class)->middleware('throttle:120,1')
    ->name('communication.receipt');
