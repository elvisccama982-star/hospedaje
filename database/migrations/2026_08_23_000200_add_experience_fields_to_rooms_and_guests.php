<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('habitaciones', function (Blueprint $table) {
            $table->string('foto_path')->nullable()->after('descripcion');
            $table->json('amenidades')->nullable()->after('foto_path');
        });
        Schema::table('huespedes', function (Blueprint $table) {
            $table->text('preferencias')->nullable()->after('notas');
            $table->boolean('vip')->default(false)->after('preferencias');
        });
    }

    public function down(): void
    {
        Schema::table('habitaciones', fn (Blueprint $table) => $table->dropColumn(['foto_path', 'amenidades']));
        Schema::table('huespedes', fn (Blueprint $table) => $table->dropColumn(['preferencias', 'vip']));
    }
};
