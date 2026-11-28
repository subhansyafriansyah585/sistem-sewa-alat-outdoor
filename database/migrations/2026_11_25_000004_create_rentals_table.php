<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rentals', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number')->unique();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->date('start_date');
            $table->date('due_date');
            $table->dateTime('returned_at')->nullable();
            $table->unsignedInteger('extra_fee')->default(0);
            $table->unsignedInteger('total_price')->default(0);
            $table->string('status')->default('dipesan');
            $table->string('payment_status')->default('belum_bayar');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['status', 'start_date', 'due_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rentals');
    }
};
