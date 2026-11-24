<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('daily_closings', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->decimal('opening_cash', 12, 2)->default(0.00);
            $table->decimal('expected_cash', 12, 2)->default(0.00);
            $table->decimal('counted_cash', 12, 2)->default(0.00);
            $table->decimal('cash_difference', 12, 2)->default(0.00);
            $table->decimal('telebirr_total', 12, 2)->default(0.00);
            $table->decimal('bank_total', 12, 2)->default(0.00);
            $table->decimal('credit_total', 12, 2)->default(0.00);
            $table->decimal('total_sales_amount', 12, 2)->default(0.00);
            $table->decimal('total_expenses_amount', 12, 2)->default(0.00);
            $table->unsignedInteger('transactions_count')->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('closed_by')->constrained('users');
            $table->timestamp('closed_at');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('daily_closings');
    }
};
