<?php

namespace App\Console\Commands;

use App\Actions\Booking\ExpirePendingBookings;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('bookings:expire')]
#[Description('Expire les réservations en ligne non payées dans le délai et libère leurs sièges')]
class ExpirePendingBookingsCommand extends Command
{
    public function handle(ExpirePendingBookings $expirePendingBookings): int
    {
        $count = $expirePendingBookings->handle();

        $this->info("{$count} réservation(s) expirée(s).");

        return self::SUCCESS;
    }
}
