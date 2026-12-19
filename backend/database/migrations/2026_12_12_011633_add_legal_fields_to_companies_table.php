<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * RCCM du transporteur et conditions particulières imprimées sur ses billets.
     */
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->string('rccm')->nullable()->after('tax_id');
            $table->text('ticket_terms')->nullable()->after('logo_path');
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn(['rccm', 'ticket_terms']);
        });
    }
};
