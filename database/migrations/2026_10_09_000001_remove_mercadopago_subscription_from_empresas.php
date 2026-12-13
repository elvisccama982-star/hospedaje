<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('empresas', 'mercadopago_subscription_id')) {
            Schema::table('empresas', function (Blueprint $table) {
                $table->dropColumn(['mercadopago_subscription_id', 'mercadopago_status']);
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('empresas', 'mercadopago_subscription_id')) {
            Schema::table('empresas', function (Blueprint $table) {
                $table->string('mercadopago_subscription_id')->nullable()->after('suscripcion_hasta');
                $table->string('mercadopago_status')->nullable()->after('mercadopago_subscription_id');
            });
        }
    }
};
