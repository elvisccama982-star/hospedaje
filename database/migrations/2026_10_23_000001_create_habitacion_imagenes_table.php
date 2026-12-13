<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('habitacion_imagenes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('habitacion_id')->constrained('habitaciones')->cascadeOnDelete();
            $table->string('ruta');
            $table->unsignedSmallInteger('orden')->default(0);
            $table->boolean('es_principal')->default(false);
            $table->string('alt_text')->nullable();
            $table->timestamps();

            $table->index(['habitacion_id', 'orden']);
        });

        $habitaciones = DB::table('habitaciones')
            ->whereNotNull('foto_path')
            ->where('foto_path', '!=', '')
            ->get(['id', 'numero', 'foto_path']);

        foreach ($habitaciones as $habitacion) {
            DB::table('habitacion_imagenes')->insert([
                'habitacion_id' => $habitacion->id,
                'ruta' => $habitacion->foto_path,
                'orden' => 0,
                'es_principal' => true,
                'alt_text' => 'Habitación '.$habitacion->numero,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('habitacion_imagenes');
    }
};
