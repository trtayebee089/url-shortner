<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('days_before');
            // Part of the key so a renewed or extended period gets its own reminders.
            $table->date('period_ends_on');
            $table->dateTime('sent_at');
            $table->unique(['subscription_id', 'days_before', 'period_ends_on'], 'subscription_reminders_once');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_reminders');
    }
};
