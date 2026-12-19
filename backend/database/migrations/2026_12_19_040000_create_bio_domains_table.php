<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bio_domains', function (Blueprint $table) {
            $table->id();
            // One custom domain per page.
            $table->foreignId('bio_page_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('domain', 191)->unique();
            // pending: waiting for the customer's DNS; active: attached to the hosting account and serving the page.
            $table->string('status', 12)->default('pending')->index();
            $table->string('txt_record', 500)->nullable();
            $table->string('last_error', 500)->nullable();
            $table->dateTime('activated_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bio_domains');
    }
};
