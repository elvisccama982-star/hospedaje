<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guest_portal_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reserva_id')->unique()->constrained('reservas')->cascadeOnDelete();
            $table->string('token', 64)->unique();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('guest_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reserva_id')->constrained('reservas')->cascadeOnDelete();
            $table->string('tipo', 30)->default('documento_identidad');
            $table->string('ruta');
            $table->string('nombre_original');
            $table->string('estado', 20)->default('pendiente');
            $table->timestamps();
        });

        Schema::create('guest_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reserva_id')->constrained('reservas')->cascadeOnDelete();
            $table->string('tipo', 40);
            $table->text('detalle')->nullable();
            $table->string('estado', 20)->default('pendiente');
            $table->timestamp('resuelto_at')->nullable();
            $table->timestamps();
        });

        Schema::create('guest_surveys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reserva_id')->unique()->constrained('reservas')->cascadeOnDelete();
            $table->unsignedTinyInteger('calificacion');
            $table->text('comentario')->nullable();
            $table->timestamps();
        });

        Schema::table('reservas', function (Blueprint $table) {
            $table->timestamp('checkin_online_at')->nullable()->after('notas');
        });
    }

    public function down(): void
    {
        Schema::table('reservas', fn (Blueprint $table) => $table->dropColumn('checkin_online_at'));
        Schema::dropIfExists('guest_surveys');
        Schema::dropIfExists('guest_requests');
        Schema::dropIfExists('guest_documents');
        Schema::dropIfExists('guest_portal_tokens');
    }
};
