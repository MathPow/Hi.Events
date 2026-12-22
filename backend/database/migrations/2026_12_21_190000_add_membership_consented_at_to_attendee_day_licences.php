<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * La federation exige la preuve que le participant a consenti avant qu'on verifie son adhesion.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('attendee_day_licences', function (Blueprint $table) {
            $table->timestamp('membership_consented_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('attendee_day_licences', function (Blueprint $table) {
            $table->dropColumn('membership_consented_at');
        });
    }
};
