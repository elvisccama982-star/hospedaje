<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            // El control de stock es opcional: los servicios (late check-out, lavandería) no llevan inventario.
            $table->boolean('controla_stock')->default(false)->after('activo');
            $table->unsignedInteger('stock')->default(0)->after('controla_stock');
            $table->unsignedInteger('stock_minimo')->default(0)->after('stock');
        });
    }

    public function down(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->dropColumn(['controla_stock', 'stock', 'stock_minimo']);
        });
    }
};
