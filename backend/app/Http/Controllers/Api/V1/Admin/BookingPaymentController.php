<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\Booking\RecordCashPayment;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\RecordCashPaymentRequest;
use App\Http\Resources\V1\BookingResource;
use App\Models\Booking;
use App\Models\User;

/**
 * Encaissement en agence d'une réservation faite en ligne.
 */
class BookingPaymentController extends Controller
{
    public function store(RecordCashPaymentRequest $request, Booking $booking, RecordCashPayment $recordCashPayment): BookingResource
    {
        /** @var User $cashier */
        $cashier = $request->user();

        return BookingResource::make($recordCashPayment->handle($booking, $request->integer('amount'), $cashier));
    }
}
