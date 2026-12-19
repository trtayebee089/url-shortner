<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->unsignedSmallInteger('tracking_limit')->nullable();
            $table->string('feed_image_url', 2048)->nullable();
        });
        Schema::create('customer_tracking_settings', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $table->text('payload');
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_tracking_settings');
        Schema::table('plans', fn (Blueprint $table) => $table->dropColumn(['tracking_limit', 'feed_image_url']));
    }
};
