<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ia_configs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->string('provider', 30)->default('gemini');
            $table->string('model')->default('gemini-3.8-flash');
            $table->text('api_key')->nullable();
            $table->boolean('use_resumen')->default(true);
            $table->timestamps();
            $table->unique('empresa_id');
        });

        Schema::create('ia_consultas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('pregunta', 500);
            $table->string('titulo')->nullable();
            $table->string('report_key', 60)->nullable();
            $table->text('sql_texto')->nullable();
            $table->json('resultado')->nullable();
            $table->json('grafico')->nullable();
            $table->boolean('favorito')->default(false);
            $table->unsignedInteger('veces')->default(1);
            $table->timestamp('ultimo_uso')->nullable();
            $table->timestamps();
            $table->index(['empresa_id', 'user_id', 'favorito']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ia_consultas');
        Schema::dropIfExists('ia_configs');
    }
};
