<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adjunto de la invitación (video, imagen o PDF) de cada evento. Aquí se guarda
 * solo el nombre: el archivo vive en el servicio de WhatsApp, que es quien lo envía.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ev_events', function (Blueprint $table) {
            $table->string('media', 120)->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('ev_events', function (Blueprint $table) {
            $table->dropColumn('media');
        });
    }
};
