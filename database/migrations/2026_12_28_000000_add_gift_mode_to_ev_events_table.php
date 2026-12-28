<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Qué pueden regalar los invitados de cada evento:
     * gifts (lista de regalos), envelopes (lluvia de sobres) o both (las dos).
     * Los eventos que ya existen quedan como estaban: con lista de regalos.
     */
    public function up(): void
    {
        Schema::table('ev_events', function (Blueprint $table) {
            $table->string('gift_mode', 20)->default('gifts')->after('location');
        });
    }

    public function down(): void
    {
        Schema::table('ev_events', function (Blueprint $table) {
            $table->dropColumn('gift_mode');
        });
    }
};
