<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Décisions de l'équipe du 9 décembre 2026 : prix VIP par ligne, type de pièce d'identité,
     * et bébés transportés sans siège (seat_number nul).
     *
     * L'index partiel est recréé explicitement : SQLite reconstruit la table lors d'un change()
     * et perdrait sinon la condition WHERE. Deux seat_number nuls ne sont jamais en conflit.
     */
    public function up(): void
    {
        Schema::table('transport_lines', function (Blueprint $table) {
            $table->unsignedInteger('vip_price')->nullable()->after('base_price');
        });

        DB::statement('DROP INDEX tickets_active_seat_unique');

        Schema::table('tickets', function (Blueprint $table) {
            $table->unsignedSmallInteger('seat_number')->nullable()->change();
            $table->string('passenger_id_type')->nullable()->after('passenger_phone');
        });

        DB::statement("CREATE UNIQUE INDEX tickets_active_seat_unique ON tickets (departure_id, seat_number) WHERE status <> 'cancelled'");
    }

    /**
     * seat_number reste nullable au retour arrière : des billets bébé peuvent exister.
     */
    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropColumn('passenger_id_type');
        });

        Schema::table('transport_lines', function (Blueprint $table) {
            $table->dropColumn('vip_price');
        });
    }
};
