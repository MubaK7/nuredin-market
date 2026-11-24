<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('customer_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers');
            $table->foreignId('sale_id')->nullable()->constrained('sales');
            $table->decimal('amount', 12, 2);
            $table->string('payment_method'); // cash, telebirr, bank_transfer
            $table->string('reference_number')->nullable();
            $table->date('payment_date');
            $table->foreignId('received_by')->constrained('users');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('supplier_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained('suppliers');
            $table->foreignId('purchase_id')->nullable()->constrained('purchases');
            $table->decimal('amount', 12, 2);
            $table->string('payment_method'); // cash, telebirr, bank_transfer
            $table->string('reference_number')->nullable();
            $table->date('payment_date');
            $table->foreignId('paid_by')->constrained('users');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('supplier_payments');
        Schema::dropIfExists('customer_payments');
    }
};
