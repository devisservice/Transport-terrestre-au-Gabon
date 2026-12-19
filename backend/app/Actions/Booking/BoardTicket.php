<?php

namespace App\Actions\Booking;

use App\Enums\DepartureStatus;
use App\Enums\TicketStatus;
use App\Exceptions\BookingException;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Contrôle d'embarquement : valide un billet scanné (QR code) une seule fois.
 */
class BoardTicket
{
    public function handle(Ticket $ticket, User $controller): Ticket
    {
        return DB::transaction(function () use ($ticket, $controller): Ticket {
            /** @var Ticket $locked */
            $locked = Ticket::query()->lockForUpdate()->with('departure')->findOrFail($ticket->id);

            if (in_array($locked->departure->status, [DepartureStatus::Cancelled, DepartureStatus::Arrived], true)) {
                throw BookingException::departureNotBoardable();
            }

            match ($locked->status) {
                TicketStatus::Reserved => throw BookingException::ticketNotPaid(),
                TicketStatus::Cancelled => throw BookingException::ticketCancelled(),
                TicketStatus::Boarded => throw BookingException::ticketAlreadyBoarded($locked->boarded_at?->format('d/m/Y à H:i') ?? ''),
                TicketStatus::Valid => null,
            };

            $locked->update([
                'status' => TicketStatus::Boarded,
                'boarded_at' => now(),
                'boarded_by_user_id' => $controller->id,
            ]);

            return $locked->load(['booking', 'departure.transportLine.originCity', 'departure.transportLine.destinationCity']);
        });
    }
}
