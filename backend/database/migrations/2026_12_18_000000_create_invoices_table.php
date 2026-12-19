<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('number', 40)->nullable()->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('subscription_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('customer_name', 120);
            $table->string('customer_email');
            $table->text('billing_address')->nullable();
            $table->string('customer_tax_id', 100)->nullable();
            $table->string('issuer_name', 120);
            $table->string('issuer_email');
            $table->text('issuer_address')->nullable();
            $table->string('subscription_description', 255)->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->date('invoice_date');
            $table->date('due_date')->index();
            $table->char('currency', 3);
            $table->json('items');
            $table->unsignedInteger('subtotal');
            $table->unsignedInteger('discount_amount')->default(0);
            $table->unsignedSmallInteger('tax_rate')->default(0);
            $table->unsignedInteger('tax_amount')->default(0);
            $table->unsignedInteger('total');
            $table->text('notes')->nullable();
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->string('payment_reference', 150)->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->timestamp('last_sent_at')->nullable();
            $table->timestamp('last_send_attempt_at')->nullable();
            $table->string('last_delivery_status', 20)->nullable();
            $table->unsignedInteger('send_count')->default(0);
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
