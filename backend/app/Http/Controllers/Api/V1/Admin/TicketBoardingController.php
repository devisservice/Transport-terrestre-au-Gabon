<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\Booking\BoardTicket;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\TicketResource;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Contrôle d'embarquement par scan du QR code du billet.
 */
class TicketBoardingController extends Controller
{
    public function store(Request $request, BoardTicket $boardTicket): TicketResource
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:64'],
        ]);

        /** @var User $controller */
        $controller = $request->user();

        // Scopé sur l'entreprise : un billet d'un autre transporteur est introuvable (404).
        $ticket = Ticket::query()->where('code', $validated['code'])->firstOrFail();

        return TicketResource::make($boardTicket->handle($ticket, $controller));
    }
}
