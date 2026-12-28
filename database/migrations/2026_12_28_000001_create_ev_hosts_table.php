<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Anfitriones: quienes organizan e invitan a un evento.
     * Cada invitado queda a nombre de un anfitrión, y su invitación sale por
     * el WhatsApp de ese anfitrión.
     */
    public function up(): void
    {
        Schema::create('ev_hosts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('event_id');
            $table->string('name', 120);
            $table->timestamps();

            $table->foreign('event_id')->references('id')->on('ev_events')->onDelete('cascade');
        });

        Schema::table('ev_guests', function (Blueprint $table) {
            $table->unsignedBigInteger('host_id')->nullable()->after('event_id');
            $table->foreign('host_id')->references('id')->on('ev_hosts')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('ev_guests', function (Blueprint $table) {
            $table->dropForeign(['host_id']);
            $table->dropColumn('host_id');
        });

        Schema::dropIfExists('ev_hosts');
    }
};
