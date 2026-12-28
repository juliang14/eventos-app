<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Programa del evento: uno o varios momentos (ceremonia, recepción...),
     * cada uno con su hora y su lugar. Los eventos que ya existen quedan con
     * un solo momento, con la fecha y el lugar que tenían.
     */
    public function up(): void
    {
        Schema::create('ev_event_moments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('ev_events')->cascadeOnDelete();
            $table->string('name', 80);
            $table->dateTime('starts_at');
            $table->string('place')->nullable();
            $table->string('address')->nullable();
            $table->timestamps();
        });

        $ahora = now();

        DB::table('ev_events')->orderBy('id')->get(['id', 'event_date', 'location'])->each(function ($evento) use ($ahora) {
            DB::table('ev_event_moments')->insert([
                'event_id' => $evento->id,
                'name' => 'Celebración',
                'starts_at' => $evento->event_date,
                'place' => $evento->location,
                'address' => null,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ev_event_moments');
    }
};
