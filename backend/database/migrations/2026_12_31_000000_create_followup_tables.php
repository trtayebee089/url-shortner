<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('followup_sends', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('key', 40);
            // What the message is about; empty for the account itself. Not nullable: a unique index treats nulls as different.
            $table->string('scope', 80)->default('');
            $table->string('channel', 8);
            $table->boolean('test')->default(false);
            $table->timestamp('sent_at');
            // The whole "never twice" guarantee.
            $table->unique(['user_id', 'key', 'scope', 'channel', 'test'], 'followup_sends_once');
            $table->index('sent_at');
        });
        Schema::table('users', fn (Blueprint $table) => $table->timestamp('unsubscribed_at')->nullable());
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('unsubscribed_at'));
        Schema::dropIfExists('followup_sends');
    }
};
