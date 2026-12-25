<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->unsignedBigInteger('price_max')->nullable();
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->unsignedBigInteger('unit_price_min')->nullable();
            $table->unsignedBigInteger('unit_price_max')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn('price_max');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn(['unit_price_min', 'unit_price_max']);
        });
    }
};
