<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        $columnCollations = collect(Schema::getColumns('links'))->pluck('collation', 'name');

        if ($columnCollations->get('short_code') === 'ascii_bin' && $columnCollations->get('custom_alias') === 'ascii_bin') {
            return;
        }

        Schema::table('links', function (Blueprint $table) {
            $table->string('short_code', 64)->charset('ascii')->collation('ascii_bin')->change();
            $table->string('custom_alias', 64)->charset('ascii')->collation('ascii_bin')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Returning to a case-insensitive index could merge valid case-distinct aliases.
    }
};
