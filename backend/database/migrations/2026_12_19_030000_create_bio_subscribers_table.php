<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bio_subscribers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bio_page_id')->constrained()->cascadeOnDelete();
            $table->string('email', 191);
            $table->dateTime('subscribed_at');
            $table->unique(['bio_page_id', 'email']);
        });
        Schema::table('bio_pages', function (Blueprint $table) {
            // Optional address that receives each new subscriber, for Zapier, Make or the owner's own tools.
            $table->string('subscriber_webhook_url', 2048)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('bio_pages', fn (Blueprint $table) => $table->dropColumn('subscriber_webhook_url'));
        Schema::dropIfExists('bio_subscribers');
    }
};
