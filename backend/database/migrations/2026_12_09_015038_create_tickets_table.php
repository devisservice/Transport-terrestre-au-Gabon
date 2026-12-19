<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Billets : un par passager et par siège.
     * L'index unique partiel garantit au niveau de la base qu'un siège ne peut être occupé
     * que par un seul billet non annulé sur un même départ (dernier rempart contre la double réservation).
     */
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('departure_id')->constrained()->restrictOnDelete();
            $table->string('code', 32)->unique();
            $table->unsignedSmallInteger('seat_number');
            $table->string('passenger_first_name');
            $table->string('passenger_last_name');
            $table->string('passenger_phone')->nullable();
            $table->string('passenger_id_number')->nullable();
            $table->string('passenger_type')->default('adult');
            $table->unsignedInteger('price');
            $table->string('status');
            $table->timestamp('boarded_at')->nullable();
            $table->foreignId('boarded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['departure_id', 'status']);
        });

        DB::statement("CREATE UNIQUE INDEX tickets_active_seat_unique ON tickets (departure_id, seat_number) WHERE status <> 'cancelled'");
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
