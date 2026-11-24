<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique(); // piece, packet, box, bottle, kilogram, liter
            $table->string('symbol', 15)->unique(); // pcs, pkt, box, btl, kg, L
            $table->boolean('allow_decimals')->default(false); // e.g., true for kg and L, false for pcs
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('units');
        Schema::dropIfExists('categories');
    }
};
