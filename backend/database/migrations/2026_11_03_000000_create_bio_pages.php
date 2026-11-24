<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bio_pages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('username', 30);
            $t->string('normalized_username', 30)->storedAs('lower(username)')->unique();
            $t->json('draft_document');
            $t->unsignedInteger('draft_schema_version')->default(1);
            $t->unsignedInteger('draft_version')->default(1);
            $t->unsignedBigInteger('published_revision_id')->nullable();
            $t->string('status', 16)->default('draft')->index();
            $t->timestamp('suspended_at')->nullable();
            $t->string('suspension_reason', 1000)->nullable();
            $t->timestamps();
        });
        Schema::create('bio_page_revisions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('bio_page_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('revision_number');
            $t->unsignedInteger('draft_version');
            $t->json('document');
            $t->unsignedInteger('schema_version')->default(1);
            $t->timestamp('published_at');
            $t->timestamp('created_at');
            $t->unique(['bio_page_id', 'revision_number']);
            $t->unique(['bio_page_id', 'draft_version']);
        });
        Schema::table('bio_pages', fn (Blueprint $t) => $t->foreign('published_revision_id')->references('id')->on('bio_page_revisions')->nullOnDelete());
        Schema::create('bio_block_keys', function (Blueprint $t) {
            $t->id();
            $t->foreignId('bio_page_id')->constrained()->cascadeOnDelete();
            $t->uuid('block_key');
            $t->boolean('retired')->default(false);
            $t->unique(['bio_page_id', 'block_key']);
        });
        Schema::create('bio_page_events', function (Blueprint $t) {
            $t->id();
            $t->uuid('event_id')->unique();
            $t->foreignId('bio_page_id')->constrained()->cascadeOnDelete();
            $t->foreignId('revision_id')->constrained('bio_page_revisions')->cascadeOnDelete();
            $t->uuid('block_key')->nullable();
            $t->string('event_type', 8);
            $t->timestamp('occurred_at')->index();
            $t->date('stat_date');
            $t->string('visitor_hash', 64);
            $t->string('referrer_host')->nullable();
            $t->string('device', 12);
            $t->char('country', 2)->nullable();
            $t->index(['bio_page_id', 'stat_date']);
        });
        Schema::create('bio_page_daily_stats', function (Blueprint $t) {
            $t->id();
            $t->foreignId('bio_page_id')->constrained()->cascadeOnDelete();
            $t->date('stat_date');
            $t->unsignedBigInteger('views')->default(0);
            $t->unsignedBigInteger('clicks')->default(0);
            $t->timestamp('updated_at');
            $t->unique(['bio_page_id', 'stat_date']);
        });
        Schema::create('bio_page_daily_visitors', function (Blueprint $t) {
            $t->id();
            $t->foreignId('bio_page_id')->constrained()->cascadeOnDelete();
            $t->date('stat_date');
            $t->string('visitor_hash', 64);
            $t->boolean('viewed')->default(false);
            $t->boolean('clicked')->default(false);
            $t->unique(['bio_page_id', 'stat_date', 'visitor_hash'], 'bio_daily_visitor_unique');
        });
        Schema::create('bio_block_daily_stats', function (Blueprint $t) {
            $t->id();
            $t->foreignId('bio_page_id')->constrained()->cascadeOnDelete();
            $t->date('stat_date');
            $t->uuid('block_key');
            $t->unsignedBigInteger('clicks')->default(0);
            $t->unique(['bio_page_id', 'stat_date', 'block_key'], 'bio_block_daily_unique');
        });
        Schema::table('abuse_reports', function (Blueprint $t) {
            $t->string('short_code', 64)->nullable()->change();
            $t->foreignId('bio_page_id')->nullable()->constrained()->nullOnDelete();
            $t->string('report_fingerprint', 64)->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('abuse_reports', function (Blueprint $t) {
            $t->dropConstrainedForeignId('bio_page_id');
            $t->dropColumn('report_fingerprint');
        });
        foreach (['bio_block_daily_stats', 'bio_page_daily_visitors', 'bio_page_daily_stats', 'bio_page_events', 'bio_block_keys'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('bio_pages', fn (Blueprint $t) => $t->dropForeign(['published_revision_id']));
        Schema::dropIfExists('bio_page_revisions');
        Schema::dropIfExists('bio_pages');
    }
};
