<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A document for every event of its organizer: each event created later is linked to it too.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('organizer_documents', function (Blueprint $table) {
            $table->boolean('all_events')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('organizer_documents', function (Blueprint $table) {
            $table->dropColumn('all_events');
        });
    }
};
