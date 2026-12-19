<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Départs datés : un voyage précis sur une ligne, avec son véhicule et son prix.
     * seat_count est figé à la création pour que changer de véhicule ne casse pas les sièges vendus.
     */
    public function up(): void
    {
        Schema::create('departures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('transport_line_id')->constrained()->restrictOnDelete();
            $table->foreignId('vehicle_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('departure_agency_id')->nullable()->constrained('agencies')->nullOnDelete();
            $table->dateTime('departs_at');
            $table->unsignedInteger('price');
            $table->unsignedSmallInteger('seat_count');
            $table->string('status')->default('scheduled');
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['transport_line_id', 'departs_at']);
            $table->index(['company_id', 'departs_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('departures');
    }
};
